<?php
// Affiche les adresses directes des cours et catégories du programme, pour aller les regarder.
// Lecture seule.
//
// Usage : docker exec mooc_php php /var/www/scripts/lot7-liens.php

define('CLI_SCRIPT', true);
require('/var/www/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');

cli_writeln('Catégories');
foreach ($DB->get_records_select('course_categories', $DB->sql_like('idnumber', '?'), ['PFTMH-B%'], 'name') as $cat) {
    cli_writeln(sprintf('  %-38s %s/course/index.php?categoryid=%d', $cat->name, $CFG->wwwroot, $cat->id));
}
$mff = $DB->get_record('course_categories', ['idnumber' => 'PFTMH-MFF']);
if ($mff) {
    cli_writeln(sprintf('  %-38s %s/course/index.php?categoryid=%d', $mff->name, $CFG->wwwroot, $mff->id));
}

cli_writeln('Quelques cours');
foreach (['M01', 'M05', 'M17', 'M26', 'MFF1'] as $code) {
    if ($c = $DB->get_record('course', ['shortname' => $code])) {
        cli_writeln(sprintf('  %-5s %-44s %s/course/view.php?id=%d   %s', $code,
            mb_strimwidth($c->fullname, 0, 44, '…'), $CFG->wwwroot, $c->id,
            $c->visible ? 'visible' : 'caché'));
    }
}

$caches = $DB->count_records_sql(
    'SELECT COUNT(*) FROM {course} c JOIN {course_categories} cc ON cc.id = c.category
     WHERE ' . $DB->sql_like('cc.idnumber', '?') . ' AND c.visible = 0', ['PFTMH-%']);
cli_writeln("Cours du programme actuellement cachés : $caches");
