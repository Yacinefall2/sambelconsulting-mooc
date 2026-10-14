<?php
// Lot 7 — Création des 31 cours du programme et de leur structure.
//
// Structure décidée le 15/09/2026 (voir JOURNAL-INSTALLATION.md) et conforme au cahier des
// charges §4.1 (parcours = bloc, module = cours, séquence = thème) :
//
//   Programme PFTMH                        (catégorie)
//     ├── Bloc 1 — Sécurité et fondamentaux     12 cours
//     ├── Bloc 2 — Techniques électriques        8 cours
//     ├── Bloc 3 — Spécialités biomédicales      7 cours
//     └── Formation de formateurs (cachée)       4 cours
//
//   Chaque cours :
//     section 0            présentation du module (durée, évaluation, seuil) et pré-test
//     sections 1 à n       une par thème du catalogue (code, durée, lieu)
//     avant-dernière       évaluation sommative du module
//     dernière             ressources
//
// Données : scripts/modules-pftmh.json, extrait de docs-reference/synthese-catalogue-PFTMH.md.
// Les contenus pédagogiques eux-mêmes (leçons, questions de quiz, tutoriels) relèvent du lot 8 :
// ce script ne pose que la structure et les emplacements.
//
// Les cours sont créés CACHÉS : un apprenant ne doit pas tomber sur un module vide. Ils seront
// rendus visibles module par module, à mesure que les contenus entrent.
//
// Idempotent : relancer le script ne crée pas de doublon et remet la structure en état.
//
// Usage : docker exec mooc_php php /var/www/scripts/lot7-creation-cours.php
//         docker exec mooc_php php /var/www/scripts/lot7-creation-cours.php --verifier   (sans écrire)

define('CLI_SCRIPT', true);
require('/var/www/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->dirroot . '/course/lib.php');

set_exception_handler(function (Throwable $e) {
    cli_problem(get_class($e) . ' : ' . $e->getMessage() . (empty($e->debuginfo) ? '' : "\n" . $e->debuginfo));
    exit(1);
});

\core\session\manager::set_user(get_admin());
$verifier = in_array('--verifier', $argv, true);

$donnees = json_decode(file_get_contents('/var/www/scripts/modules-pftmh.json'), true, 512, JSON_THROW_ON_ERROR);
// Objectifs et compétences, extraits des rubriques « OBJECTIFS DE LA FORMATION » et
// « COMPÉTENCES ACQUISES » de chaque fiche.
$apprentissages = json_decode(file_get_contents('/var/www/scripts/objectifs-competences-pftmh.json'),
    true, 512, JSON_THROW_ON_ERROR);
cli_writeln(count($donnees) . ' modules lus dans le catalogue' . ($verifier ? ' (mode vérification, rien n\'est écrit)' : ''));

// ---------------------------------------------------------------------------------------------
// Catégories : le programme, puis une par bloc.
// ---------------------------------------------------------------------------------------------
$blocs = [
    '1' => ['nom' => 'Bloc 1 — Sécurité et fondamentaux', 'idnumber' => 'PFTMH-B1', 'visible' => 1],
    '2' => ['nom' => 'Bloc 2 — Techniques électriques', 'idnumber' => 'PFTMH-B2', 'visible' => 1],
    '3' => ['nom' => 'Bloc 3 — Spécialités biomédicales', 'idnumber' => 'PFTMH-B3', 'visible' => 1],
    // Ces modules s'adressent aux formateurs, pas aux techniciens : catégorie cachée.
    'MFF' => ['nom' => 'Formation de formateurs', 'idnumber' => 'PFTMH-MFF', 'visible' => 0],
];

/** Crée la catégorie si elle n'existe pas, et renvoie son identifiant. */
function categorie(string $idnumber, string $nom, string $description, int $visible, ?int $parent, bool $verifier): ?int {
    global $DB;
    if ($cat = $DB->get_record('course_categories', ['idnumber' => $idnumber])) {
        // La description annonce le nombre de modules : elle est rafraîchie à chaque passage,
        // car au tout premier la catégorie est encore vide.
        if (!$verifier && $cat->description !== $description) {
            core_course_category::get($cat->id, MUST_EXIST, true)
                ->update(['description' => $description, 'descriptionformat' => FORMAT_HTML]);
            cli_writeln("  ↻ catégorie « {$cat->name} » : description mise à jour");
        } else {
            cli_writeln("  = catégorie « {$cat->name} »");
        }
        return (int) $cat->id;
    }
    if ($verifier) {
        cli_writeln("  → catégorie « $nom » (à créer)");
        return null;
    }
    $cat = core_course_category::create([
        'name' => $nom,
        'idnumber' => $idnumber,
        'description' => $description,
        'descriptionformat' => FORMAT_HTML,
        'visible' => $visible,
        'parent' => $parent ?? 0,
    ]);
    cli_writeln("  → catégorie « $nom » créée");
    return (int) $cat->id;
}

cli_writeln('Catégories');
$programmeid = categorie('PFTMH-PROGRAMME', 'Programme PFTMH',
    '<p>Programme de Formation des Techniciens de Maintenance Hospitalière — 27 modules répartis en '
    . '3 blocs, plus 4 modules de formation de formateurs.</p>', 1, null, $verifier);

$categories = [];
foreach ($blocs as $cle => $bloc) {
    // PHP transforme les clés « 1 », « 2 », « 3 » en entiers : on compare sur des chaînes.
    $nb = count(array_filter($donnees, fn($m) => $m['bloc'] === (string) $cle));
    $categories[$cle] = categorie($bloc['idnumber'], $bloc['nom'],
        "<p>$nb modules du catalogue de formation PFTMH.</p>", $bloc['visible'], $programmeid, $verifier);
}

// ---------------------------------------------------------------------------------------------
// Un cours par module.
// ---------------------------------------------------------------------------------------------
cli_writeln('Cours');
$cree = $maj = $inchange = $competencesposees = 0;

foreach ($donnees as $module) {
    $code = $module['code'];
    $titre = $module['titre'];
    $duree = $module['duree_fiche'] ?? $module['duree_themes'];
    $theorie = array_sum(array_map(fn($t) => $t['lieu'] === 'theorie' ? $t['duree'] : 0, $module['themes']));
    $pratique = $duree - $theorie;

    // Objectifs et compétences de la fiche : le plan d'action les demande dans la description du
    // cours, et les compétences sont imprimées sur l'attestation de réussite (champ de cours
    // « pftmh_competences », élément « Compétences validées » du modèle du lot 4).
    $objectifs = $apprentissages[$code]['objectifs'] ?? [];
    $competences = $apprentissages[$code]['competences'] ?? [];

    $liste = fn(array $items) => '<ul>' . implode('', array_map(fn($i) => '<li>' . s($i) . '</li>', $items)) . '</ul>';

    $presentation = '<div class="pftmh-module">'
        . '<p><strong>' . $duree . ' heures</strong> — ' . count($module['themes']) . ' thèmes, '
        . 'dont ' . $theorie . ' h de théorie en ligne et ' . $pratique . ' h de pratique à l\'atelier de Dosso.</p>'
        . ($objectifs ? '<p><strong>Objectifs :</strong></p>' . $liste($objectifs) : '')
        . ($competences ? '<p><strong>À l\'issue du module, vous saurez :</strong></p>' . $liste($competences) : '')
        . ($module['evaluation'] ? '<p><strong>Évaluation :</strong> ' . s($module['evaluation']) . '</p>' : '')
        . '<p>Le module est validé à partir de <strong>12/20</strong>. Sa validation donne une attestation '
        . 'de réussite et un badge.</p>'
        . '</div>';

    // Sur l'attestation, les compétences tiennent sur une ou deux lignes : phrase unique, séparée
    // par des points-virgules, comme sur le modèle validé le 18/09.
    $compattestation = '';
    if ($competences) {
        $parties = array_map(fn($c) => rtrim(trim($c), '.'), $competences);
        $parties[0] = core_text::strtoupper(core_text::substr($parties[0], 0, 1)) . core_text::substr($parties[0], 1);
        for ($i = 1; $i < count($parties); $i++) {
            $parties[$i] = core_text::strtolower(core_text::substr($parties[$i], 0, 1)) . core_text::substr($parties[$i], 1);
        }
        $compattestation = implode(' ; ', $parties) . '.';
    }

    $existant = $DB->get_record('course', ['shortname' => $code]);

    if ($verifier) {
        cli_writeln(sprintf('  %s %-5s %-52s %2d thèmes  %3d h', $existant ? '=' : '→', $code,
            mb_strimwidth($titre, 0, 52, '…'), count($module['themes']), $duree));
        continue;
    }

    if (!$existant) {
        $course = create_course((object) [
            'category' => $categories[$module['bloc']],
            'fullname' => $code . ' — ' . $titre,
            'shortname' => $code,
            'idnumber' => 'PFTMH-' . $code,
            'summary' => $presentation,
            'summaryformat' => FORMAT_HTML,
            'format' => 'topics',
            'numsections' => count($module['themes']) + 2,
            'enablecompletion' => 1,
            'showgrades' => 1,
            'showreports' => 1,
            'visible' => 0,          // caché tant que les contenus ne sont pas entrés
            'lang' => 'fr',
            'customfield_pftmh_code' => 'PFTMH-' . $code,
            'customfield_pftmh_duree' => $duree . ' h',
        ]);
        $cree++;
        $marque = '→';
    } else {
        $course = $existant;
        $modifs = [];
        if ($course->fullname !== $code . ' — ' . $titre) {
            $modifs['fullname'] = $code . ' — ' . $titre;
        }
        if ($course->summary !== $presentation) {
            $modifs['summary'] = $presentation;
        }
        if ((int) $course->category !== (int) $categories[$module['bloc']]) {
            $modifs['category'] = $categories[$module['bloc']];
        }
        if ($modifs) {
            update_course((object) (['id' => $course->id] + $modifs));
            $maj++;
            $marque = '↻';
        } else {
            $inchange++;
            $marque = '=';
        }
    }

    // ------------------------------------------- Compétences imprimées sur l'attestation
    // Les champs de cours du PFTMH sont **verrouillés** (décision du lot 4) : `update_course()`
    // les ignore, puisqu'il ne touche qu'aux champs modifiables dans le formulaire. On passe
    // donc par l'API des champs personnalisés.
    if ($compattestation !== '') {
        $handler = \core_course\customfield\course_handler::create();
        foreach ($handler->get_instance_data($course->id, true) as $champ) {
            if ($champ->get_field()->get('shortname') !== 'pftmh_competences') {
                continue;
            }
            if ((string) $champ->get_value() === $compattestation) {
                break;
            }
            if (!$champ->get('id')) {
                $champ->set('contextid', context_course::instance($course->id)->id);
            }
            $champ->set($champ->datafield(), $compattestation);
            $champ->set('valueformat', FORMAT_HTML);
            $champ->save();
            $competencesposees++;
            break;
        }
    }

    // ----------------------------------------------------------------- Sections du cours
    $nbsections = count($module['themes']) + 2;   // thèmes + évaluation + ressources
    course_create_sections_if_missing($course, range(0, $nbsections));

    // Un module qui a reçu ses contenus (lot 8) : ses sections de thème et d'évaluation sont
    // écrites par `lot8-contenu-module.php`, sans les mentions « à intégrer ». Ce script n'y
    // touche plus — même garde que pour les Ressources (audit du 13/10/2026).
    $aducontenu = $DB->record_exists_sql(
        "SELECT 1 FROM {course_modules} cm JOIN {modules} m ON m.id = cm.module
          WHERE cm.course = ? AND m.name IN ('page', 'quiz', 'assign', 'book', 'lesson', 'resource', 'scorm')",
        [$course->id]);

    $sections = [];
    // Section 0 : présentation du module (décision du 15/09) — le résumé du cours n'est pas
    // affiché sur la page du cours en format « thématiques ».
    $sections[0] = ['name' => null, 'summary' => $presentation];
    foreach ($module['themes'] as $i => $theme) {
        $lieu = $theme['lieu'] === 'pratique' ? 'Pratique — atelier de Dosso' : 'Théorie — en ligne';
        $sections[$i + 1] = [
            'name' => 'Thème ' . ($i + 1) . ' — ' . $theme['titre'],
            // Codes au format du catalogue, PFTMH-Mxx-nnn (décisions du 15/09).
            'summary' => '<p><strong>PFTMH-' . $theme['code'] . '</strong> · ' . $theme['duree'] . ' h · ' . $lieu . '</p>'
                . '<p><em>Contenu à intégrer : support de cours, puis quiz formatif de fin de thème.</em></p>',
            'ne_pas_ecraser' => $aducontenu,
        ];
    }
    $sections[$nbsections - 1] = [
        'name' => 'Évaluation du module',
        'summary' => ($module['evaluation'] ? '<p>' . s($module['evaluation']) . '</p>' : '')
            . '<p>Note sur 20, validation à partir de <strong>12/20</strong>. '
            . '<em>Épreuve à intégrer.</em></p>',
        'ne_pas_ecraser' => $aducontenu,
    ];
    $sections[$nbsections] = [
        'name' => 'Ressources',
        'summary' => '<p><em>Bibliographie, webographie et documents de référence du module, à intégrer.</em></p>',
        // Ce texte n'est qu'un marque-place : il est remplacé par `lot7-ressources-modules.php`,
        // qui y verse les liens, l'inventaire et la bibliographie du catalogue. Ne jamais le
        // réécrire par-dessus un contenu déjà versé — ce script a effacé les 31 sections
        // Ressources le 13/10 avant que cette garde soit posée.
        'ne_pas_ecraser' => true,
    ];

    foreach ($sections as $numero => $contenu) {
        $section = $DB->get_record('course_sections', ['course' => $course->id, 'section' => $numero]);
        if (!$section) {
            continue;
        }
        // Une section dont le contenu est produit par un autre script n'est initialisée qu'une
        // fois : si elle n'est plus vide, on la laisse telle quelle.
        if (!empty($contenu['ne_pas_ecraser']) && trim((string) $section->summary) !== ''
                && $section->summary !== $contenu['summary']) {
            if ($section->name !== $contenu['name']) {
                $DB->set_field('course_sections', 'name', $contenu['name'], ['id' => $section->id]);
            }
            continue;
        }
        if ($section->name !== $contenu['name'] || $section->summary !== $contenu['summary']) {
            $DB->update_record('course_sections', (object) [
                'id' => $section->id,
                'name' => $contenu['name'],
                'summary' => $contenu['summary'],
                'summaryformat' => FORMAT_HTML,
                'timemodified' => time(),
            ]);
        }
    }
    rebuild_course_cache($course->id, true);

    cli_writeln(sprintf('  %s %-5s %-52s %2d thèmes  %3d h', $marque, $code,
        mb_strimwidth($titre, 0, 52, '…'), count($module['themes']), $duree));
}

if (!$verifier) {
    cli_writeln("Bilan : $cree créés, $maj mis à jour, $inchange inchangés ; "
        . "$competencesposees champ(s) « Compétences validées » posé(s) pour l'attestation.");
    purge_all_caches();
}
cli_writeln('Terminé.');
