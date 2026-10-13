<?php
// Détail de l'activité d'attestation du cours de test : emplacement, restrictions, réglages.
// Lecture seule.

define('CLI_SCRIPT', true);
require('/var/www/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');

$course = $DB->get_record('course', ['shortname' => $argv[1] ?? 'TEST-LOT3'], '*', MUST_EXIST);
foreach ($DB->get_records('customcert', ['course' => $course->id]) as $cert) {
    $cm = get_coursemodule_from_instance('customcert', $cert->id, $course->id);
    $section = $DB->get_record('course_sections', ['id' => $cm->section]);
    cli_writeln('Activité : ' . $cert->name);
    cli_writeln('  section       : ' . $section->section . ' « ' . ($section->name ?: 'sans nom') . ' »');
    cli_writeln('  restrictions  : ' . ($cm->availability ?: 'aucune'));
    cli_writeln('  visible       : ' . $cm->visible);
    foreach (['emailstudents', 'emailteachers', 'emailothers', 'verifyany', 'requiredtime',
              'protection', 'deliveryoption'] as $champ) {
        if (property_exists($cert, $champ)) {
            cli_writeln(sprintf('  %-13s : %s', $champ, var_export($cert->$champ, true)));
        }
    }
}
