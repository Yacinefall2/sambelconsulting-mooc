<?php
// Lot 6 — Suppression des données de test avant l'ouverture aux apprenants (plan d'action lot 6 :
// « liste des données de test à supprimer », déroulée au lot 9).
//
// Supprime :
//   - les comptes de test (apprenant.test, formateur.test, tuteur.test, gestionnaire.test,
//     inscription.test, aminata.test…) et les 30 apprenants fictifs importés au lot 2 ;
//   - les cours TEST-LOT3 et TEST-CERTIF, avec leurs activités, badges et attestations ;
//   - les cohortes régionales fictives (Dakar, Thiès… — districts sénégalais de l'import) ;
//   - la catégorie qui contenait ces cours, si elle est vide ;
//   - les badges de site de test (« TEST… »), que la suppression d'un cours n'emporte pas ;
//   - les traces des comptes de test dans les vrais modules (tentatives de quiz, achèvements,
//     badges et attestations délivrés), effacées avant les comptes (audit du 13/10/2026) ;
//   - l'inscription du gabarit par la cohorte « Tous les Apprenants » et son auto-inscription :
//     sans cela, chaque vrai apprenant serait inscrit au cours modèle.
//
// NE SUPPRIME PAS : le compte administrateur, la cohorte « Tous les Apprenants » (cohorte de
// production du plugin local_pftmh), le cours gabarit GABARIT-ADDIE-01 (modèle, caché),
// la catégorie cachée PFTMH-ADMIN et ses modèles de questionnaires, les modèles d'attestation et
// de certificat, les réglages du site.
//
// Sans option : liste seulement (aucune suppression). Avec --confirmer : supprime.
// Usage : docker exec mooc_php php /var/www/scripts/lot6-supprimer-donnees-test.php [--confirmer]

define('CLI_SCRIPT', true);
require('/var/www/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->dirroot . '/user/lib.php');
require_once($CFG->dirroot . '/cohort/lib.php');
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->libdir . '/badgeslib.php');
require_once($CFG->dirroot . '/mod/quiz/locallib.php');

[$options] = cli_get_params(['confirmer' => false, 'help' => false]);
\core\session\manager::set_user(get_admin());

// Comptes : suffixe « .test » (comptes de test des lots 2 à 5) et adresses « @exemple.local »
// (apprenants fictifs de l'import du lot 2). Le compte admin et les comptes réels sont épargnés.
$comptes = $DB->get_records_select('user',
    "deleted = 0 AND id <> :admin AND id <> :guest AND (" . $DB->sql_like('username', ':suffixe')
    . " OR " . $DB->sql_like('email', ':domaine') . ")",
    ['admin' => get_admin()->id, 'guest' => $CFG->siteguest, 'suffixe' => '%.test', 'domaine' => '%@exemple.local'],
    'username', 'id, username, email');

$cours = $DB->get_records_select('course', 'shortname IN (?, ?)', ['TEST-LOT3', 'TEST-CERTIF'],
    'shortname', 'id, shortname, fullname, category');

// Cohortes régionales fictives de l'import du lot 2 (districts sénégalais).
// « Tous les Apprenants » est CONSERVÉE : c'est la cohorte de production, où le plugin
// local_pftmh place chaque nouvel inscrit et qui sera synchronisée avec les 27 modules.
// La suppression des comptes fictifs la vide d'elle-même.
$cohortes = [];
foreach (['Dakar', 'Thies', 'Ziguinchor', 'Kaolack', 'SaintLouis', 'Tambacounda', 'Kolda',
        'Fatick', 'Louga', 'Matam'] as $nom) {
    if ($c = $DB->get_record('cohort', ['idnumber' => $nom], 'id, name, idnumber')) {
        $cohortes[$c->id] = $c;
    }
}

// Badges de site de test (lot 4) : ils ne sont rattachés à aucun cours.
$badges = $DB->get_records_select('badge', 'type = ? AND ' . $DB->sql_like('name', '?'),
    [BADGE_TYPE_SITE, 'TEST%'], 'id', 'id, name');

// Inscriptions du gabarit qui l'ouvriraient aux vrais apprenants.
$gabarit = $DB->get_record('course', ['shortname' => 'GABARIT-ADDIE-01'], 'id');
$inscriptionsgabarit = $gabarit ? $DB->get_records_select('enrol',
    "courseid = ? AND (enrol = 'cohort' OR (enrol = 'self' AND status = ?))",
    [$gabarit->id, ENROL_INSTANCE_ENABLED]) : [];

// Traces des comptes de test dans les vrais modules.
$traces = ['tentatives' => 0, 'achevements' => 0, 'badges' => 0, 'attestations' => 0];
if ($comptes) {
    [$insql, $inparams] = $DB->get_in_or_equal(array_keys($comptes));
    $traces['tentatives'] = $DB->count_records_select('quiz_attempts', "userid $insql", $inparams);
    $traces['achevements'] = $DB->count_records_select('course_completions',
        "userid $insql AND timecompleted IS NOT NULL", $inparams);
    $traces['badges'] = $DB->count_records_select('badge_issued', "userid $insql", $inparams);
    $traces['attestations'] = $DB->count_records_select('customcert_issues', "userid $insql", $inparams);
}

cli_writeln('Données de test repérées :');
cli_writeln('  Comptes (' . count($comptes) . ') : ' . (count($comptes)
    ? implode(', ', array_column($comptes, 'username')) : 'aucun'));
cli_writeln('  Cours (' . count($cours) . ') : ' . (count($cours)
    ? implode(', ', array_column($cours, 'shortname')) : 'aucun'));
cli_writeln('  Cohortes (' . count($cohortes) . ') : ' . (count($cohortes)
    ? implode(', ', array_column($cohortes, 'name')) : 'aucune'));
cli_writeln('  Badges de site (' . count($badges) . ') : ' . (count($badges)
    ? implode(', ', array_column($badges, 'name')) : 'aucun'));
cli_writeln('  Inscriptions du gabarit à retirer (' . count($inscriptionsgabarit) . ') : '
    . (count($inscriptionsgabarit) ? implode(', ', array_column($inscriptionsgabarit, 'enrol')) : 'aucune'));
cli_writeln(sprintf('  Traces des comptes de test : %d tentatives, %d achèvements, %d badges, %d attestations',
    $traces['tentatives'], $traces['achevements'], $traces['badges'], $traces['attestations']));

if (!$options['confirmer']) {
    cli_writeln('');
    cli_writeln('Rien n\'a été supprimé. Relancer avec --confirmer pour supprimer ces données.');
    cli_writeln('Faire une sauvegarde avant (bash scripts/sauvegarde.sh).');
    exit(0);
}

cli_writeln('');
cli_writeln('Suppression…');
$categories = [];
foreach ($cours as $c) {
    $categories[$c->category] = true;
    delete_course($c->id, false);
    cli_writeln("  → cours {$c->shortname} supprimé");
}
foreach ($badges as $b) {
    (new badge($b->id))->delete(false);
    cli_writeln("  → badge de site « {$b->name} » supprimé");
}
foreach ($inscriptionsgabarit as $instance) {
    enrol_get_plugin($instance->enrol)->delete_instance($instance);
    cli_writeln("  → inscription « {$instance->enrol} » du gabarit retirée");
}
// Traces des comptes de test, avant les comptes : delete_user() ne retire ni les tentatives de
// quiz ni les attestations délivrées.
foreach ($comptes as $u) {
    foreach ($DB->get_records('quiz_attempts', ['userid' => $u->id]) as $tentative) {
        quiz_delete_attempt($tentative, $DB->get_record('quiz', ['id' => $tentative->quiz]));
    }
    $DB->delete_records('course_completions', ['userid' => $u->id]);
    $DB->delete_records('course_completion_crit_compl', ['userid' => $u->id]);
    $DB->delete_records('badge_issued', ['userid' => $u->id]);
    $DB->delete_records('badge_criteria_met', ['userid' => $u->id]);
    $DB->delete_records('customcert_issues', ['userid' => $u->id]);
}
foreach ($comptes as $u) {
    delete_user($DB->get_record('user', ['id' => $u->id]));
    cli_writeln("  → compte {$u->username} supprimé");
}
foreach ($cohortes as $co) {
    cohort_delete_cohort($co);
    cli_writeln("  → cohorte {$co->name} supprimée");
}
// Catégories devenues vides (catégorie de test du lot 3).
foreach (array_keys($categories) as $categorieid) {
    $categorie = core_course_category::get($categorieid, IGNORE_MISSING, true);
    if ($categorie && !$categorie->has_courses() && !$categorie->has_children() && $categorie->id != 0) {
        cli_writeln("  → catégorie « {$categorie->name} » supprimée");
        $categorie->delete_full(false);
    }
}

fix_course_sortorder();
purge_all_caches();
cli_writeln('Terminé. Vérifier ensuite la page d\'accueil et la liste des cours.');
