<?php
// Montre, pour chaque cours, les méthodes d'inscription en place et le nombre d'inscrits.
// Lecture seule : sert à comprendre pourquoi un cours n'apparaît pas dans « Mes cours ».
//
// Usage : docker exec mooc_php php /var/www/scripts/lot7-etat-inscriptions.php

define('CLI_SCRIPT', true);
require('/var/www/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->libdir . '/enrollib.php');

$cohorte = $DB->get_record('cohort', ['name' => 'Tous les Apprenants']);
cli_writeln('Cohorte « Tous les Apprenants » : '
    . ($cohorte ? $DB->count_records('cohort_members', ['cohortid' => $cohorte->id]) . ' membres' : 'absente'));

cli_writeln('Cours — méthodes d\'inscription');
$cours = $DB->get_records_sql(
    'SELECT c.id, c.shortname, c.fullname, c.visible
       FROM {course} c
       JOIN {course_categories} cc ON cc.id = c.category
      WHERE c.id <> ? ORDER BY cc.name, c.shortname', [SITEID]);

foreach ($cours as $c) {
    $methodes = [];
    foreach (enrol_get_instances($c->id, false) as $instance) {
        $actif = $instance->status == ENROL_INSTANCE_ENABLED ? '' : ' (désactivée)';
        $methodes[] = $instance->enrol . $actif;
    }
    $inscrits = $DB->count_records_sql(
        'SELECT COUNT(DISTINCT ue.userid) FROM {user_enrolments} ue
           JOIN {enrol} e ON e.id = ue.enrolid WHERE e.courseid = ?', [$c->id]);
    cli_writeln(sprintf('  %-16s %-9s %2d inscrits   %s', $c->shortname,
        $c->visible ? 'visible' : 'caché', $inscrits, implode(', ', $methodes) ?: 'aucune'));
}
