<?php
// Lot 7 (suite) — Ressources en ligne dans la section « Ressources » de chaque module.
//
// Verse dans chaque cours les adresses web citées par sa fiche du catalogue, après vérification :
// 161 adresses testées une par une, dont 21 remplacées parce que la page d'origine avait disparu
// (voir docs-reference/liens-ressources-PFTMH.md pour le détail et les motifs). Depuis l'audit du
// 13/10/2026 : 160 adresses (doublon retiré dans M11), et tout remplacement chez un autre éditeur
// porte la mention « remplacement proposé, à confirmer ».
//
// Les adresses que les sites refusent de laisser tester automatiquement sont intégrées telles
// quelles, avec la mention « adresse à vérifier ».
//
// La bibliographie (ouvrages, normes, textes réglementaires) n'est pas touchée ici : elle n'a pas
// d'adresse web et sera ajoutée avec les contenus, au lot 8.
//
// Idempotent : la section est réécrite à l'identique si rien n'a changé.
//
// Usage : docker exec mooc_php php /var/www/scripts/lot7-ressources-modules.php
//         docker exec mooc_php php /var/www/scripts/lot7-ressources-modules.php --verifier

define('CLI_SCRIPT', true);
require('/var/www/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->dirroot . '/course/lib.php');

set_exception_handler(function (Throwable $e) {
    cli_problem(get_class($e) . ' : ' . $e->getMessage());
    exit(1);
});

\core\session\manager::set_user(get_admin());
$verifier = in_array('--verifier', $argv, true);

$ressources = json_decode(file_get_contents('/var/www/scripts/liens-modules-pftmh.json'),
    true, 512, JSON_THROW_ON_ERROR);

// Inventaire du catalogue (§10) : ressources HUMATEM, OMS / OpenWHO et externes, rattachées aux
// modules — par le catalogue lui-même pour les ressources externes, par proposition pour les
// autres (le catalogue ne donne alors que l'équipement concerné).
$inventaire = json_decode(file_get_contents('/var/www/scripts/inventaire-ressources-pftmh.json'),
    true, 512, JSON_THROW_ON_ERROR);
$parmodule = [];
foreach ($inventaire as $r) {
    foreach ($r['modules'] as $code) {
        $parmodule[$code][] = $r;
    }
}

// Bibliographie des fiches : ouvrages, normes et textes réglementaires, cités sans adresse web.
$bibliographie = json_decode(file_get_contents('/var/www/scripts/biblio-modules-pftmh.json'),
    true, 512, JSON_THROW_ON_ERROR);
foreach (array_keys($bibliographie) as $code) {
    if (!isset($ressources[$code])) {
        $ressources[$code] = [];
    }
}
foreach (array_keys($parmodule) as $code) {
    if (!isset($ressources[$code])) {
        $ressources[$code] = [];   // module qui n'a que des ressources d'inventaire
    }
}

cli_writeln(count($ressources) . ' modules ont des ressources en ligne dans le catalogue'
    . ($verifier ? ' (mode vérification)' : ''));

$ecrits = $inchanges = $sans = 0;

foreach ($ressources as $code => $liens) {
    $course = $DB->get_record('course', ['shortname' => $code]);
    if (!$course) {
        cli_problem("  cours absent : $code");
        continue;
    }

    // La section « Ressources » est la dernière du cours.
    $section = $DB->get_record_sql(
        'SELECT * FROM {course_sections} WHERE course = ? ORDER BY section DESC', [$course->id], IGNORE_MULTIPLE);
    if (!$section || $section->name !== 'Ressources') {
        cli_problem("  section « Ressources » introuvable dans $code");
        continue;
    }

    $items = '';
    $avecnote = 0;
    foreach ($liens as $lien) {
        $mention = '';
        if ($lien['note'] === 'adresse mise à jour') {
            $mention = ' <em>(adresse mise à jour)</em>';
        } else if ($lien['note'] === 'adresse à vérifier') {
            $mention = ' <em>(adresse à vérifier)</em>';
            $avecnote++;
        } else if ($lien['note'] === 'remplacement proposé, à confirmer') {
            // Ressource d'un autre éditeur que celle du catalogue (audit du 13/10/2026).
            $mention = ' <em>(remplacement proposé, à confirmer)</em>';
            $avecnote++;
        }
        $items .= '<li><a href="' . s($lien['url']) . '" target="_blank" rel="noopener">'
            . s($lien['intitule']) . '</a>' . $mention . "</li>\n";
    }

    $resume = '';
    if ($items) {
        $resume .= "<h4>Ressources en ligne</h4>\n<ul>\n" . $items . "</ul>\n";
    }

    // Ressources de l'inventaire (HUMATEM, OMS / OpenWHO, externes).
    if (!empty($parmodule[$code])) {
        $resume .= "<h4>Ressources repérées par le catalogue (inventaire §10)</h4>\n";
        // Attribution des licences (plan d'action, lot 8) : HUMATEM et OMS publient sous licence
        // Creative Commons BY-NC-SA ; la ressource est citée avec son auteur, sans usage commercial.
        $licences = array_filter($parmodule[$code], fn($r) => preg_match('/^(HUM|OMS)-/', $r['code']));
        if ($licences) {
            $resume .= "<p><small>Les ressources HUMATEM et OMS sont citées sous leur licence Creative "
                . "Commons (BY-NC-SA) : usage non commercial, attribution à leur auteur, partage dans "
                . "les mêmes conditions.</small></p>\n";
        }
        $resume .= "<ul>\n";
        foreach ($parmodule[$code] as $r) {
            $mention = $r['rattachement'] === 'catalogue'
                ? ''
                : ' <em>(rattachement proposé, à confirmer)</em>';
            if (!empty($r['mention'])) {
                $mention .= ' <em>(' . s($r['mention']) . ')</em>';
            }
            $auteur = str_starts_with($r['code'], 'HUM-') ? ' · © HUMATEM, CC BY-NC-SA'
                : (str_starts_with($r['code'], 'OMS-') ? ' · © OMS, CC BY-NC-SA 3.0 IGO' : '');
            $titre = s($r['code'] . ' — ' . $r['titre']);
            if ($r['url']) {
                $resume .= '<li><a href="' . s($r['url']) . '" target="_blank" rel="noopener">' . $titre
                    . '</a> · ' . s($r['type']) . $auteur . $mention . "</li>\n";
            } else if (!empty($r['mention'])) {
                $resume .= '<li>' . $titre . ' · ' . s($r['type']) . $auteur . $mention . "</li>\n";
            } else {
                $resume .= '<li>' . $titre . ' · ' . s($r['type']) . $auteur
                    . ' <em>(document à fournir : aucune adresse publique)</em>' . $mention . "</li>\n";
            }
        }
        $resume .= "</ul>\n";
    }

    // Bibliographie : citations sans adresse (ouvrages, normes, textes réglementaires).
    if (!empty($bibliographie[$code])) {
        $resume .= "<h4>Bibliographie et textes de référence</h4>\n"
            . "<p>Références citées par la fiche du module. Ces documents n'ont pas d'adresse en "
            . "ligne : ce sont des ouvrages, des normes ou des textes réglementaires, à se procurer "
            . "auprès de leur éditeur.</p>\n<ul>\n";
        foreach ($bibliographie[$code] as $reference) {
            $resume .= '<li>' . s($reference) . "</li>\n";
        }
        $resume .= "</ul>\n";
    }

    if ($section->summary === $resume) {
        $inchanges++;
        $marque = '=';
    } else {
        if (!$verifier) {
            $DB->update_record('course_sections', (object) [
                'id' => $section->id,
                'summary' => $resume,
                'summaryformat' => FORMAT_HTML,
                'timemodified' => time(),
            ]);
            rebuild_course_cache($course->id, true);
        }
        $ecrits++;
        $marque = '→';
    }

    cli_writeln(sprintf('  %s %-5s %2d ressources%s', $marque, $code, count($liens),
        $avecnote ? sprintf(', dont %d à vérifier', $avecnote) : ''));
}

// Modules sans aucune ressource en ligne dans le catalogue.
foreach ($DB->get_records_sql(
    'SELECT c.shortname FROM {course} c JOIN {course_categories} cc ON cc.id = c.category
      WHERE ' . $DB->sql_like('cc.idnumber', '?') . ' ORDER BY c.shortname', ['PFTMH-%']) as $c) {
    if (!isset($ressources[$c->shortname])) {
        cli_writeln('  · ' . $c->shortname . ' : aucune ressource en ligne dans le catalogue');
        $sans++;
    }
}

cli_writeln(sprintf('Bilan : %d sections %s, %d inchangées, %d modules sans ressource en ligne.',
    $ecrits, $verifier ? 'à écrire' : 'écrites', $inchanges, $sans));

if (!$verifier) {
    purge_all_caches();
}
cli_writeln('Terminé.');
