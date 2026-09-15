<?php
// Lot 2 — Comptes de test, un par rôle, pour vérifier les permissions.
//
// Crée (si absents) apprenant.test, tuteur.test, formateur.test, gestionnaire.test,
// inscrit les trois premiers au cours gabarit avec leur rôle et attribue le rôle
// Gestionnaire au niveau du site. Idempotent : peut être relancé sans doublon.
//
// Usage : docker exec mooc_php php /var/www/scripts/lot2-comptes-test-roles.php --password=MotDePasse

define('CLI_SCRIPT', true);
require('/var/www/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->dirroot . '/user/lib.php');

[$options] = cli_get_params(['password' => '', 'course' => 'GABARIT-ADDIE-01']);
if ($options['password'] === '') {
    cli_error('Préciser --password=...');
}

$course = $DB->get_record('course', ['shortname' => $options['course']], '*', MUST_EXIST);
$manual = enrol_get_plugin('manual');
$instance = $DB->get_record('enrol', ['courseid' => $course->id, 'enrol' => 'manual'], '*', MUST_EXIST);

$accounts = [
    'apprenant.test'    => ['Apprenant', 'student'],
    'tuteur.test'       => ['Tuteur', 'teacher'],
    'formateur.test'    => ['Formateur', 'editingteacher'],
    'gestionnaire.test' => ['Gestionnaire', 'manager'],
];

foreach ($accounts as $username => [$label, $roleshort]) {
    $user = $DB->get_record('user', ['username' => $username, 'deleted' => 0]);
    if (!$user) {
        $id = user_create_user((object) [
            'username'   => $username,
            'auth'       => 'manual',
            'confirmed'  => 1,
            'mnethostid' => $CFG->mnet_localhost_id,
            'firstname'  => 'Test',
            'lastname'   => $label,
            'email'      => $username . '@exemple.local',
            'password'   => $options['password'],
            'lang'       => 'fr',
        ]);
        $user = $DB->get_record('user', ['id' => $id], '*', MUST_EXIST);
        cli_writeln("Créé : $username");
    } else {
        cli_writeln("Existant : $username");
    }

    $roleid = $DB->get_field('role', 'id', ['shortname' => $roleshort], MUST_EXIST);
    if ($roleshort === 'manager') {
        role_assign($roleid, $user->id, context_system::instance()->id);
    } else if (!is_enrolled(context_course::instance($course->id), $user)) {
        $manual->enrol_user($instance, $user->id, $roleid);
    }
}
