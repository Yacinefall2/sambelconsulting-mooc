<?php
// Lot 7 (suite) — Emplacements réservés des 11 tutoriels du PFTMH.
//
// Décision du 15/09/2026 : tant que les fichiers ne sont pas livrés, chaque tutoriel du catalogue
// (§11) a sa place réservée dans le thème concerné, sans contenu de remplacement. L'emplacement
// est **caché aux apprenants** et visible des formateurs et administrateurs.
//
//   8 tutoriels MINDRAY (T-P01 à T-P08) : le catalogue les dit « produits » ; les fichiers
//     (vidéo, livret, quiz) ne nous ont pas été remis — question Q9, bloquante.
//   3 tutoriels « districts » (T-N01 à T-N03) : à produire en 2026 — question Q10.
//
// Le catalogue ne rattache aucun tutoriel à un module : les 11 rattachements sont des propositions,
// alignées sur la question Q11 envoyée à Sambel, et tous marqués « à confirmer » (audit du
// 13/10/2026 ; les premiers emplacements, posés ailleurs, ont été retirés).
//
// Idempotent : un emplacement déjà posé n'est pas recréé.
//
// Usage : docker exec mooc_php php /var/www/scripts/lot7-tutoriels-emplacements.php
//         docker exec mooc_php php /var/www/scripts/lot7-tutoriels-emplacements.php --verifier

define('CLI_SCRIPT', true);
require('/var/www/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/course/modlib.php');

set_exception_handler(function (Throwable $e) {
    cli_problem(get_class($e) . ' : ' . $e->getMessage());
    exit(1);
});

\core\session\manager::set_user(get_admin());
$verifier = in_array('--verifier', $argv, true);

$tutoriels = json_decode(file_get_contents('/var/www/scripts/tutoriels-pftmh.json'),
    true, 512, JSON_THROW_ON_ERROR);
$moduleetiquette = $DB->get_field('modules', 'id', ['name' => 'label'], MUST_EXIST);

cli_writeln(count($tutoriels) . ' tutoriels au catalogue' . ($verifier ? ' (mode vérification)' : ''));
$poses = $existants = 0;

foreach ($tutoriels as $t) {
    $course = $DB->get_record('course', ['shortname' => $t['module']]);
    if (!$course) {
        cli_problem("  cours absent : {$t['module']}");
        continue;
    }

    $nom = 'Tutoriel ' . $t['code'] . ' — ' . $t['titre'];
    $existe = $DB->record_exists_select('label', 'course = ? AND ' . $DB->sql_like('intro', '?'),
        [$course->id, '%' . $t['code'] . '%']);
    if ($existe) {
        $existants++;
        cli_writeln(sprintf('  = %-6s %s', $t['code'], $t['module']));
        continue;
    }

    $statut = $t['statut'] === 'produit'
        ? 'Tutoriel <strong>déjà produit</strong> selon le catalogue ; les fichiers (vidéo, livret, '
          . 'quiz) restent à fournir.'
        : 'Tutoriel <strong>à produire</strong> : synopsis, storyboard, vidéo en français sous-titrée, '
          . 'livret pédagogique et grille d\'évaluation.';
    $confirmation = $t['rattachement'] === 'a_confirmer'
        ? '<p><em>Rattachement à ce module à confirmer par Sambel.</em></p>'
        : '';

    $texte = '<div class="pftmh-tutoriel">'
        . '<h4>' . s($nom) . '</h4>'
        . '<p><strong>Équipement :</strong> ' . s($t['equipement']) . '</p>'
        . '<p><strong>Contenus prévus :</strong> ' . s($t['contenus']) . '</p>'
        . '<p>' . $statut . '</p>'
        . $confirmation
        . '<p><em>Emplacement réservé : à rendre visible une fois les fichiers intégrés.</em></p>'
        . '</div>';

    if (!$verifier) {
        add_moduleinfo((object) [
            'modulename' => 'label',
            'module' => $moduleetiquette,
            'course' => $course->id,
            'section' => $t['theme'],
            'name' => $nom,
            'visible' => 0,          // caché aux apprenants tant qu'il est vide
            'introeditor' => ['text' => $texte, 'format' => FORMAT_HTML, 'itemid' => 0],
        ], $course);
        rebuild_course_cache($course->id, true);
    }
    $poses++;
    cli_writeln(sprintf('  → %-6s %s, thème %d%s', $t['code'], $t['module'], $t['theme'],
        $t['rattachement'] === 'a_confirmer' ? '  (rattachement à confirmer)' : ''));
}

cli_writeln(sprintf('Bilan : %d emplacements %s, %d déjà en place.', $poses,
    $verifier ? 'à poser' : 'posés', $existants));
if (!$verifier) {
    purge_all_caches();
}
cli_writeln('Terminé.');
