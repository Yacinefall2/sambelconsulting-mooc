<?php
// Lot 5 — Tableaux de bord (décisions du 18/09/2026, voir JOURNAL-INSTALLATION.md).
//
//   D1  tableau de bord commun à tous (personnalisation interdite) : vue d'ensemble des cours
//       (cours en cours et progression), chronologie (échéances), calendrier, éléments récents,
//       derniers badges — cahier des charges §7.2, caractéristiques MOOC
//   D2  bloc « Statistiques du programme » visible des seuls gestionnaires et administrateurs
//   D3  rapports personnalisés (exportables CSV/Excel), réservés aux gestionnaires, alignés sur
//       les indicateurs du cahier des charges §11
//
// Le formateur suit ses apprenants avec les rapports natifs de chaque cours (achèvement, carnet
// de notes, participants) : pas de bloc dédié (un bloc du tableau de bord ne peut être réservé
// qu'à un rôle du site, et « formateur » est un rôle de cours).
// Idempotent ; les rapports existants ne sont recréés qu'avec --recreer-rapports.
//
// Usage : docker exec mooc_php php /var/www/scripts/lot5-tableaux-de-bord.php [--recreer-rapports]

define('CLI_SCRIPT', true);
require('/var/www/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->dirroot . '/my/lib.php');

use core_reportbuilder\local\helpers\report as rb;
use core_reportbuilder\local\filters\date;
use core_reportbuilder\local\filters\select;
use core_reportbuilder\local\models\report as report_model;

set_exception_handler(function (Throwable $e) {
    cli_problem(get_class($e) . ' : ' . $e->getMessage() . (empty($e->debuginfo) ? '' : "\n" . $e->debuginfo));
    exit(1);
});

[$options] = cli_get_params(['recreer-rapports' => false]);
\core\session\manager::set_user(get_admin());
$syscontext = context_system::instance();
$userrole = $DB->get_record('role', ['shortname' => 'user'], '*', MUST_EXIST);
$managerrole = $DB->get_record('role', ['shortname' => 'manager'], '*', MUST_EXIST);

// ---------------------------------------------------------------------------------------------
cli_writeln('D3 — Rapports personnalisés (gestionnaires et administrateurs)');

/**
 * Crée un rapport personnalisé réservé aux gestionnaires.
 *
 * @param array $colonnes [identifiant, aggregation|null, intitulé|null]
 */
function rapport(string $nom, string $source, array $colonnes, array $conditions, array $valeurs,
        array $filtres, bool $recreer): int {
    global $DB, $managerrole;
    $existant = $DB->get_record('reportbuilder_report', ['name' => $nom, 'type' => 0]);
    if ($existant && !$recreer) {
        cli_writeln("  = $nom");
        return (int) $existant->id;
    }
    if ($existant) {
        rb::delete_report((int) $existant->id);
    }
    $report = rb::create_report((object) ['name' => $nom, 'source' => $source, 'uniquerows' => 0], false);
    $id = (int) $report->get('id');
    foreach ($colonnes as [$identifiant, $aggregation, $intitule]) {
        $colonne = rb::add_report_column($id, $identifiant);
        if ($aggregation) {
            $colonne->set('aggregation', $aggregation);
        }
        if ($intitule) {
            $colonne->set('heading', $intitule);
        }
        $colonne->update();
    }
    foreach ($conditions as $condition) {
        rb::add_report_condition($id, $condition);
    }
    if ($valeurs) {
        \core_reportbuilder\manager::get_report_from_id($id)->set_condition_values($valeurs);
    }
    foreach ($filtres as $filtre) {
        rb::add_report_filter($id, $filtre);
    }
    \core_reportbuilder\reportbuilder\audience\systemrole::create($id, ['roles' => [$managerrole->id]]);
    cli_writeln("  → $nom (id $id)");
    return $id;
}

$apprenants = ['role:archetype_operator' => select::EQUAL_TO, 'role:archetype_value' => 'student'];
$participants = \core_course\reportbuilder\datasource\participants::class;
$rapports = [];

// Détail par apprenant et par module (inscrits, actifs, progression, note, dernier accès).
$rapports['suivi'] = rapport('PFTMH — Suivi des apprenants par module', $participants, [
    ['user:fullname', null, 'Apprenant'],
    ['user:email', null, null],
    ['user:profilefield_categorieprofessionnelle', null, null],
    ['cohort:name', 'groupconcatdistinct', 'Cohortes'],
    ['course:customfield_pftmh_code', null, 'Code du module'],
    ['course:fullname', null, 'Module'],
    ['enrolment:timestarted', null, 'Inscrit le'],
    ['access:timeaccess', null, 'Dernier accès au module'],
    ['completion:progresspercent', null, 'Progression'],
    ['completion:grade', null, 'Note'],
    ['completion:completed', null, 'Module validé'],
], ['role:archetype'], $apprenants,
    ['cohort:cohortselect', 'course:courseselector', 'user:lastaccess', 'completion:completed'], $options['recreer-rapports']);

// Indicateurs du cahier des charges §11 : taux d'achèvement des modules (> 60 %) et réussite.
$rapports['modules'] = rapport('PFTMH — Taux d\'achèvement et de réussite par module', $participants, [
    ['course:customfield_pftmh_code', null, 'Code du module'],
    ['course:fullname', null, 'Module'],
    ['user:fullname', 'countdistinct', 'Apprenants inscrits'],
    ['completion:completed', 'percent', 'Taux d\'achèvement'],
    ['completion:grade', 'avg', 'Note moyenne'],
], ['role:archetype'], $apprenants, ['course:courseselector', 'cohort:cohortselect'], $options['recreer-rapports']);

// Taux de réussite aux évaluations par cohorte (> 70 %) : une ligne par cohorte et par module
// (un apprenant membre de plusieurs cohortes compte dans chacune).
$rapports['cohortes'] = rapport('PFTMH — Réussite par cohorte', $participants, [
    ['cohort:name', null, 'Cohorte'],
    ['course:customfield_pftmh_code', null, 'Code du module'],
    ['user:fullname', 'countdistinct', 'Apprenants inscrits'],
    ['completion:completed', 'percent', 'Taux de réussite (modules validés)'],
    ['completion:grade', 'avg', 'Note moyenne'],
], ['role:archetype'], $apprenants, ['cohort:cohortselect', 'course:courseselector'], $options['recreer-rapports']);

// Certificats délivrés (> 100 à un an) : un badge accompagne chaque attestation et le certificat.
$rapports['badges'] = rapport('PFTMH — Badges et certifications délivrés', \core_badges\reportbuilder\datasource\users::class, [
    ['badge:name', null, 'Badge'],
    ['course:customfield_pftmh_code', null, 'Code du module'],
    ['course:fullname', null, 'Module'],
    ['user:fullname', null, 'Apprenant'],
    ['cohort:name', 'groupconcatdistinct', 'Cohortes'],
    ['badge_issued:issued', null, 'Délivré le'],
], ['badge_issued:issued'], ['badge_issued:issued_operator' => date::DATE_NOT_EMPTY],
    ['badge:name', 'badge_issued:issued', 'cohort:cohortselect'], $options['recreer-rapports']);

// Apprenants inscrits sur la plateforme (> 200 à six mois) et dernière connexion.
$rapports['inscrits'] = rapport('PFTMH — Comptes inscrits et dernière connexion', \core_user\reportbuilder\datasource\users::class, [
    ['user:fullname', null, 'Nom'],
    ['user:email', null, null],
    ['user:profilefield_categorieprofessionnelle', null, null],
    ['cohort:name', 'groupconcatdistinct', 'Cohortes'],
    ['user:timecreated', null, 'Compte créé le'],
    ['user:lastaccess', null, 'Dernière connexion'],
], [], [], ['user:lastaccess', 'user:timecreated', 'cohort:cohortselect', 'user:profilefield_categorieprofessionnelle'],
    $options['recreer-rapports']);

// ---------------------------------------------------------------------------------------------
cli_writeln('D1/D2 — Tableau de bord par défaut');
$page = $DB->get_record_select('my_pages', 'userid IS NULL AND name = ? AND private = ?',
    ['__default', MY_PAGE_PRIVATE], '*', MUST_EXIST);

function bloc(stdClass $page, string $blockname, string $region, int $weight, ?stdClass $config = null): int {
    global $DB;
    $conditions = ['blockname' => $blockname, 'parentcontextid' => context_system::instance()->id,
        'pagetypepattern' => 'my-index', 'subpagepattern' => (string) $page->id];
    if ($existant = $DB->get_record('block_instances', $conditions)) {
        $DB->update_record('block_instances', (object) ['id' => $existant->id, 'defaultregion' => $region,
            'defaultweight' => $weight, 'configdata' => $config ? base64_encode(serialize($config)) : $existant->configdata,
            'timemodified' => time()]);
        cli_writeln("  = bloc $blockname");
        return (int) $existant->id;
    }
    $id = $DB->insert_record('block_instances', (object) ($conditions + [
        'showinsubcontexts' => 0, 'requiredbytheme' => 0, 'defaultregion' => $region, 'defaultweight' => $weight,
        'configdata' => $config ? base64_encode(serialize($config)) : '', 'timecreated' => time(), 'timemodified' => time(),
    ]));
    context_block::instance($id);
    cli_writeln("  → bloc $blockname ajouté ($region)");
    return (int) $id;
}

$lien = fn(string $url, string $texte) => '<li><a href="' . $CFG->wwwroot . $url . '">' . $texte . '</a></li>';
$statistiques = '<p>Indicateurs du programme, exportables en CSV ou Excel depuis chaque rapport.</p><ul>'
    . $lien('/reportbuilder/view.php?id=' . $rapports['inscrits'], 'Comptes inscrits et dernière connexion')
    . $lien('/reportbuilder/view.php?id=' . $rapports['modules'], 'Taux d\'achèvement et de réussite par module')
    . $lien('/reportbuilder/view.php?id=' . $rapports['cohortes'], 'Réussite par cohorte')
    . $lien('/reportbuilder/view.php?id=' . $rapports['badges'], 'Badges et certifications délivrés')
    . $lien('/reportbuilder/view.php?id=' . $rapports['suivi'], 'Suivi des apprenants par module')
    . '</ul><p>Satisfaction : le questionnaire « Satisfaction à chaud » (modèle du cours caché '
    . '« Modèles de la plateforme ») sera posé dans chaque module avec ses contenus ; ses résultats se '
    . 'lisent ensuite dans l\'activité, onglet « Analyse ». '
    . 'Tous les rapports : <a href="' . $CFG->wwwroot . '/reportbuilder/index.php">Rapports personnalisés</a>.</p>';

$statsid = bloc($page, 'html', 'content', -10,
    (object) ['title' => 'Statistiques du programme', 'text' => $statistiques, 'format' => FORMAT_HTML]);
// Tous les blocs dans la colonne principale : dans Boost, la colonne de côté est un tiroir replié
// et les badges n'y seraient pas visibles (constaté le 21/09/2026).
bloc($page, 'myoverview', 'content', -5);
bloc($page, 'badges', 'content', -3);
bloc($page, 'timeline', 'content', 0);
bloc($page, 'recentlyaccesseditems', 'content', 3);
bloc($page, 'calendar_month', 'content', 5);

// Bloc de statistiques : caché à tous (utilisateur authentifié), visible des gestionnaires.
$statscontext = context_block::instance($statsid);
assign_capability('moodle/block:view', CAP_PREVENT, $userrole->id, $statscontext->id, true);
assign_capability('moodle/block:view', CAP_ALLOW, $managerrole->id, $statscontext->id, true);
$statscontext->mark_dirty();
cli_writeln('  → « Statistiques du programme » : visible des gestionnaires et administrateurs seulement');

// ---------------------------------------------------------------------------------------------
cli_writeln('D1 — Personnalisation du tableau de bord interdite');
if ($DB->record_exists('role_capabilities', ['roleid' => $userrole->id, 'contextid' => $syscontext->id,
        'capability' => 'moodle/my:manageblocks', 'permission' => CAP_ALLOW])) {
    unassign_capability('moodle/my:manageblocks', $userrole->id, $syscontext->id);
    cli_writeln('  → utilisateur authentifié : moodle/my:manageblocks retiré');
} else {
    cli_writeln('  = moodle/my:manageblocks non accordé');
}
$copies = $DB->count_records_select('my_pages', 'userid IS NOT NULL AND name = ? AND private = ?', ['__default', MY_PAGE_PRIVATE]);
if ($copies) {
    my_reset_page_for_all_users(MY_PAGE_PRIVATE, 'my-index');
    cli_writeln("  → $copies tableau(x) de bord personnel(s) remis au modèle commun");
}

purge_all_caches();
cli_writeln('Terminé.');
