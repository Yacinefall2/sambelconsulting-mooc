<?php
// Pourquoi un apprenant ne voit-il pas un module dans « Mes cours » ?
// Vérifie, pour un compte donné : appartenance à la cohorte, inscription au cours, statut de
// l'inscription, dates du cours, visibilité.
// Lecture seule.
//
// Usage : docker exec mooc_php php /var/www/scripts/lot7-diag-apprenant.php [identifiant] [cours]

define('CLI_SCRIPT', true);
require('/var/www/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->libdir . '/enrollib.php');

$identifiant = $argv[1] ?? 'apprenant.test';
$raccourci = $argv[2] ?? 'M01';

$user = $DB->get_record('user', ['username' => $identifiant], '*', MUST_EXIST);
$course = $DB->get_record('course', ['shortname' => $raccourci], '*', MUST_EXIST);

cli_writeln("Compte : {$user->firstname} {$user->lastname} ({$user->username}), id {$user->id}");
cli_writeln("Cours  : {$course->fullname}");
cli_writeln('  visible      : ' . ($course->visible ? 'oui' : 'non'));
cli_writeln('  début        : ' . ($course->startdate ? userdate($course->startdate) : 'aucune'));
cli_writeln('  fin          : ' . ($course->enddate ? userdate($course->enddate) : 'aucune'));

$cohortes = $DB->get_records_sql(
    'SELECT c.name FROM {cohort} c JOIN {cohort_members} m ON m.cohortid = c.id WHERE m.userid = ?',
    [$user->id]);
cli_writeln('Cohortes du compte : ' . (implode(', ', array_column($cohortes, 'name')) ?: 'aucune'));

$inscriptions = $DB->get_records_sql(
    'SELECT ue.id, e.enrol, ue.status, ue.timestart, ue.timeend, e.status AS instancestatus
       FROM {user_enrolments} ue JOIN {enrol} e ON e.id = ue.enrolid
      WHERE e.courseid = ? AND ue.userid = ?', [$course->id, $user->id]);
if (!$inscriptions) {
    cli_writeln('Inscription au cours : AUCUNE');
} else {
    foreach ($inscriptions as $i) {
        cli_writeln(sprintf('Inscription : méthode %s, inscription %s, méthode %s, du %s au %s',
            $i->enrol,
            $i->status == ENROL_USER_ACTIVE ? 'active' : 'suspendue',
            $i->instancestatus == ENROL_INSTANCE_ENABLED ? 'activée' : 'désactivée',
            $i->timestart ? userdate($i->timestart) : '—',
            $i->timeend ? userdate($i->timeend) : '—'));
    }
}

cli_writeln('Vu par Moodle comme « cours de l\'utilisateur » : '
    . (enrol_get_all_users_courses($user->id, true) ? count(enrol_get_all_users_courses($user->id, true)) . ' cours' : 'aucun'));
foreach (enrol_get_all_users_courses($user->id, true) as $c) {
    cli_writeln('  - ' . $c->shortname);
}
