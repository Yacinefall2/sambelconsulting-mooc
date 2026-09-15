<?php
// Sauvegarde .mbz d'un cours gabarit, sans données utilisateurs.
//
// Reproduit les options de la sauvegarde manuelle du lot 1 : activités, blocs, fichiers,
// filtres et banque de questions ; ni utilisateurs, ni rôles attribués, ni badges, ni
// événements du calendrier, ni journaux.
//
// Usage :
//   docker exec mooc_php php /var/www/scripts/sauvegarder-gabarit.php \
//       --course=GABARIT-ADDIE-01 --output=/var/www/moodledata/gabarit.mbz
//   docker cp mooc_php:/var/www/moodledata/gabarit.mbz gabarits/<nom>.mbz

define('CLI_SCRIPT', true);
require('/var/www/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');

[$options] = cli_get_params(['course' => 'GABARIT-ADDIE-01', 'output' => '']);
if ($options['output'] === '') {
    cli_error('Préciser --output=/chemin/fichier.mbz');
}

$course = $DB->get_record('course', ['shortname' => $options['course']], '*', MUST_EXIST);
$admin = get_admin();

$bc = new backup_controller(backup::TYPE_1COURSE, $course->id, backup::FORMAT_MOODLE,
    backup::INTERACTIVE_NO, backup::MODE_GENERAL, $admin->id);
$plan = $bc->get_plan();

$settings = [
    'users' => 0, 'anonymize' => 0, 'role_assignments' => 0, 'activities' => 1, 'blocks' => 1,
    'files' => 1, 'filters' => 1, 'comments' => 0, 'badges' => 0, 'calendarevents' => 0,
    'userscompletion' => 0, 'logs' => 0, 'grade_histories' => 0, 'questionbank' => 1,
    'groups' => 0, 'competencies' => 0, 'customfield' => 0, 'contentbankcontent' => 0,
    'xapistate' => 0, 'legacyfiles' => 0,
];
foreach ($settings as $name => $value) {
    if ($plan->setting_exists($name)) {
        $setting = $plan->get_setting($name);
        if ($setting->get_status() === base_setting::NOT_LOCKED) {
            $setting->set_value($value);
        }
    }
}
$plan->get_setting('filename')->set_value(basename($options['output']));

$bc->execute_plan();
$file = $bc->get_results()['backup_destination'];
$file->copy_content_to($options['output']);
$file->delete();

cli_writeln("Sauvegarde écrite : {$options['output']} (" . filesize($options['output']) . ' octets)');
foreach ($settings as $name => $value) {
    if ($plan->setting_exists($name)) {
        cli_writeln("  $name = " . (int) $plan->get_setting($name)->get_value());
    }
}
$bc->destroy();
