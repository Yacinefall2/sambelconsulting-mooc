<?php
// Contrôle de la création des cours du lot 7 : catégories, cours, sections, champs du catalogue.
// Lecture seule.
//
// Usage : docker exec mooc_php php /var/www/scripts/lot7-verifier.php

define('CLI_SCRIPT', true);
require('/var/www/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');

$attendu = json_decode(file_get_contents('/var/www/scripts/modules-pftmh.json'), true, 512, JSON_THROW_ON_ERROR);

cli_writeln('Catégories');
$categories = $DB->get_records_select('course_categories', $DB->sql_like('idnumber', '?'), ['PFTMH-%'], 'name');
foreach ($categories as $cat) {
    $nb = $DB->count_records('course', ['category' => $cat->id]);
    cli_writeln(sprintf('  %-40s %2d cours   %s', $cat->name, $nb, $cat->visible ? 'visible' : 'cachée'));
}

cli_writeln('Cours et sections');
$total = ['cours' => 0, 'sections' => 0, 'ecarts' => []];
foreach ($attendu as $module) {
    $course = $DB->get_record('course', ['shortname' => $module['code']]);
    if (!$course) {
        $total['ecarts'][] = $module['code'] . ' : cours absent';
        continue;
    }
    $total['cours']++;
    // Sections attendues : 0 (présentation) + un thème + évaluation + ressources.
    $attendues = count($module['themes']) + 3;
    $reelles = $DB->count_records('course_sections', ['course' => $course->id]);
    $total['sections'] += $reelles;
    if ($reelles !== $attendues) {
        $total['ecarts'][] = sprintf('%s : %d sections au lieu de %d', $module['code'], $reelles, $attendues);
    }
    $sansnom = $DB->count_records_select('course_sections',
        'course = ? AND section > 0 AND (name IS NULL OR name = ?)', [$course->id, '']);
    if ($sansnom) {
        $total['ecarts'][] = sprintf('%s : %d sections sans intitulé', $module['code'], $sansnom);
    }
}
cli_writeln(sprintf('  %d cours sur %d, %d sections au total', $total['cours'], count($attendu), $total['sections']));

cli_writeln('Champs du catalogue (code et durée, utilisés par l\'attestation)');
$handler = \core_course\customfield\course_handler::create();
$exemples = 0;
foreach (['M01', 'M17', 'M26', 'MFF2'] as $code) {
    $course = $DB->get_record('course', ['shortname' => $code]);
    if (!$course) {
        continue;
    }
    $valeurs = [];
    foreach ($handler->get_instance_data($course->id) as $donnee) {
        if ($donnee->get_value()) {
            $valeurs[$donnee->get_field()->get('shortname')] = $donnee->get_value();
        }
    }
    cli_writeln(sprintf('  %-5s %-32s %s', $code, $course->fullname,
        json_encode($valeurs, JSON_UNESCAPED_UNICODE)));
    $exemples++;
}

cli_writeln('Écarts');
if ($total['ecarts']) {
    foreach ($total['ecarts'] as $e) {
        cli_writeln('  ⚠ ' . $e);
    }
} else {
    cli_writeln('  aucun');
}
