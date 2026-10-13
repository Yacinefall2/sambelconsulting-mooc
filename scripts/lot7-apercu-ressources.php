<?php
// Affiche, en texte, la section « Ressources » d'un module — pour relire ce que voit l'apprenant.
// Lecture seule.
//
// Usage : docker exec mooc_php php /var/www/scripts/lot7-apercu-ressources.php [M23]

define('CLI_SCRIPT', true);
require('/var/www/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');

$code = $argv[1] ?? 'M23';
$course = $DB->get_record('course', ['shortname' => $code], '*', MUST_EXIST);
$section = $DB->get_record('course_sections', ['course' => $course->id, 'name' => 'Ressources'], '*', MUST_EXIST);

$texte = str_replace(['</li>', '</h4>', '</p>', '</ul>'], ["\n", "\n", "\n", "\n"], $section->summary);
$texte = html_entity_decode(strip_tags($texte), ENT_QUOTES, 'UTF-8');
$texte = preg_replace("/\n{2,}/", "\n", $texte);

cli_writeln($course->fullname . ' — section Ressources');
cli_writeln(str_repeat('-', 60));
cli_writeln(trim($texte));
