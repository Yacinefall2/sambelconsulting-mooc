<?php
// Affiche ou cache tous les cours du programme PFTMH, d'un seul coup.
//
// En développement local, les 31 modules sont visibles : c'est la seule façon de vérifier le
// parcours d'un apprenant de bout en bout. **Avant la mise en ligne**, il faut les cacher : un
// apprenant ne doit pas trouver des modules vides. Ils seront rouverts un par un, à mesure que
// les contenus entrent (voir PROCEDURE-DEPLOIEMENT.md).
//
// La catégorie « Formation de formateurs » reste cachée dans les deux cas : ces modules ne
// s'adressent pas aux techniciens.
//
// Décision du 13/10/2026 : **la visibilité suit le contenu**. Un module n'est ouvert qu'une fois
// ses contenus intégrés ; les modules encore vides restent cachés. C'est le mode --selon-contenu,
// à relancer après chaque intégration de contenu. Un apprenant ne doit jamais tomber sur un
// module vide.
//
// Usage : docker exec mooc_php php /var/www/scripts/lot7-visibilite-cours.php --selon-contenu
//         docker exec mooc_php php /var/www/scripts/lot7-visibilite-cours.php --visibles
//         docker exec mooc_php php /var/www/scripts/lot7-visibilite-cours.php --caches
//         docker exec mooc_php php /var/www/scripts/lot7-visibilite-cours.php            (état)

define('CLI_SCRIPT', true);
require('/var/www/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->dirroot . '/course/lib.php');

\core\session\manager::set_user(get_admin());

$visibles = in_array('--visibles', $argv, true);
$caches = in_array('--caches', $argv, true);
$seloncontenu = in_array('--selon-contenu', $argv, true);

/**
 * Un module a-t-il de quoi travailler ? Le forum d'annonces, l'attestation et les étiquettes
 * d'emplacement réservé ne comptent pas : ils sont posés par la structure, pas par les contenus.
 */
function a_du_contenu(int $courseid): bool {
    global $DB;
    return $DB->record_exists_select('course_modules',
        'course = ? AND module IN (SELECT id FROM {modules} WHERE name IN (?, ?, ?, ?, ?, ?, ?, ?))',
        [$courseid, 'page', 'quiz', 'assign', 'book', 'lesson', 'resource', 'url', 'scorm']);
}

$cours = $DB->get_records_sql(
    'SELECT c.id, c.shortname, c.fullname, c.visible, cc.idnumber AS categorie
       FROM {course} c
       JOIN {course_categories} cc ON cc.id = c.category
      WHERE ' . $DB->sql_like('cc.idnumber', '?') . ' AND c.id <> ?
      ORDER BY c.shortname', ['PFTMH-B%', SITEID]);
$formateurs = $DB->get_records_sql(
    'SELECT c.id, c.shortname, c.visible FROM {course} c
       JOIN {course_categories} cc ON cc.id = c.category
      WHERE cc.idnumber = ?', ['PFTMH-MFF']);

if (!$visibles && !$caches && !$seloncontenu) {
    $nbvisibles = count(array_filter($cours, fn($c) => $c->visible));
    $avec = count(array_filter($cours, fn($c) => a_du_contenu($c->id)));
    cli_writeln(sprintf('Modules des 3 blocs : %d visibles sur %d, dont %d avec des contenus',
        $nbvisibles, count($cours), $avec));
    cli_writeln(sprintf('Modules de formation de formateurs : %d, tous %s',
        count($formateurs), count(array_filter($formateurs, fn($c) => $c->visible)) ? 'visibles' : 'cachés'));
    cli_writeln('Ajouter --selon-contenu, --visibles ou --caches pour changer.');
    exit(0);
}

$cible = $visibles ? 1 : 0;
$change = 0;
foreach ($cours as $c) {
    // En mode --selon-contenu, chaque module est jugé sur ce qu'il contient.
    $voulu = $seloncontenu ? (int) a_du_contenu($c->id) : $cible;
    if ((int) $c->visible !== $voulu) {
        course_change_visibility($c->id, (bool) $voulu);
        cli_writeln(sprintf('  %s %s', $voulu ? '→ visible' : '· caché  ', $c->shortname));
        $change++;
    }
}
// Les modules de formation de formateurs restent cachés en toutes circonstances.
foreach ($formateurs as $c) {
    if ((int) $c->visible !== 0) {
        course_change_visibility($c->id, false);
    }
}

purge_all_caches();

if ($seloncontenu) {
    $ouverts = array_filter($cours, fn($c) => a_du_contenu($c->id));
    cli_writeln(sprintf('%d module(s) changé(s). %d module(s) ouvert(s) : %s.',
        $change, count($ouverts), $ouverts ? implode(', ', array_column($ouverts, 'shortname')) : 'aucun'));
    cli_writeln('Les modules sans contenu restent cachés. À relancer après chaque intégration.');
} else {
    cli_writeln(sprintf('%d modules %s. Les modules de formation de formateurs restent cachés.',
        $change, $cible ? 'rendus visibles' : 'cachés'));
    if ($cible) {
        cli_writeln('Rappel : relancer avec --selon-contenu ou --caches avant la mise en ligne.');
    }
}
