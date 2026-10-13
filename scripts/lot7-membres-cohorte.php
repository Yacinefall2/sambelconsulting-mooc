<?php
// Liste les membres de la cohorte « Tous les Apprenants » : identifiant, méthode d'authentification
// et nombre de cours où la synchronisation les a inscrits. Lecture seule.
//
// Usage : docker exec mooc_php php /var/www/scripts/lot7-membres-cohorte.php

define('CLI_SCRIPT', true);
require('/var/www/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->libdir . '/enrollib.php');

$membres = $DB->get_records_sql(
    'SELECT u.id, u.username, u.auth, u.firstname, u.lastname
       FROM {user} u
       JOIN {cohort_members} m ON m.userid = u.id
       JOIN {cohort} c ON c.id = m.cohortid
      WHERE c.idnumber = ? AND u.deleted = 0
      ORDER BY u.username', ['tous-apprenants']);

cli_writeln(count($membres) . ' membres');
$i = 0;
foreach ($membres as $m) {
    if ($i++ >= 8) {
        continue;
    }
    $cours = enrol_get_all_users_courses($m->id, true);
    cli_writeln(sprintf('  %-22s %-8s %-28s %d cours', $m->username, $m->auth,
        $m->firstname . ' ' . $m->lastname, count($cours)));
}
if (count($membres) > 8) {
    cli_writeln('  … et ' . (count($membres) - 8) . ' autres');
}
