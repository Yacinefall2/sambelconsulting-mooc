<?php
// Ajoute un compte de test à la cohorte « Tous les Apprenants », pour qu'il voie les modules.
//
// L'ajout automatique à la cohorte (plugin local_pftmh) ne concerne que les comptes créés en
// ligne par les apprenants (authentification « email »). Les comptes de test créés par
// l'administrateur, comme apprenant.test, doivent donc être ajoutés à la main — c'est sans effet
// sur la règle, qui reste inchangée pour les vrais apprenants.
//
// Usage : docker exec mooc_php php /var/www/scripts/lot7-ajouter-compte-test-cohorte.php [identifiant…]
//         (par défaut : apprenant.test)

define('CLI_SCRIPT', true);
require('/var/www/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->dirroot . '/cohort/lib.php');
require_once($CFG->dirroot . '/enrol/cohort/locallib.php');
require_once($CFG->libdir . '/enrollib.php');

\core\session\manager::set_user(get_admin());

$identifiants = array_slice($argv, 1) ?: ['apprenant.test'];
$cohorte = $DB->get_record('cohort', ['idnumber' => 'tous-apprenants'], '*', MUST_EXIST);

foreach ($identifiants as $identifiant) {
    $user = $DB->get_record('user', ['username' => $identifiant, 'deleted' => 0]);
    if (!$user) {
        cli_problem("compte introuvable : $identifiant");
        continue;
    }
    if ($DB->record_exists('cohort_members', ['cohortid' => $cohorte->id, 'userid' => $user->id])) {
        cli_writeln("  = $identifiant est déjà dans la cohorte");
    } else {
        cohort_add_member($cohorte->id, $user->id);
        cli_writeln("  → $identifiant ajouté à la cohorte « {$cohorte->name} »");
    }
}

// La synchronisation inscrit aussitôt les nouveaux membres dans tous les modules.
enrol_cohort_sync(new null_progress_trace());

foreach ($identifiants as $identifiant) {
    if ($user = $DB->get_record('user', ['username' => $identifiant, 'deleted' => 0])) {
        cli_writeln(sprintf('  %s : %d cours', $identifiant, count(enrol_get_all_users_courses($user->id, true))));
    }
}
purge_all_caches();
cli_writeln('Terminé.');
