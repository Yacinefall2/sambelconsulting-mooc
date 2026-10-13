<?php
// Décrit le parcours d'un apprenant qui crée son compte : réglages d'inscription en ligne,
// confirmation par courriel, champs demandés, et ce qui se passe à la première connexion.
// Lecture seule.
//
// Usage : docker exec mooc_php php /var/www/scripts/etat-inscription-en-ligne.php

define('CLI_SCRIPT', true);
require('/var/www/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');

cli_writeln('Création de compte');
cli_writeln('  méthode d\'inscription en ligne : ' . (get_config('core', 'registerauth') ?: 'désactivée'));
cli_writeln('  méthodes d\'authentification actives : ' . get_config('core', 'auth'));
cli_writeln('  validation par l\'administrateur : '
    . (get_config('auth_email', 'authnoauth') ? 'oui' : 'non — confirmation par courriel seulement'));
cli_writeln('  domaines de courriel autorisés : ' . (get_config('core', 'allowemailaddresses') ?: 'tous'));
cli_writeln('  politique du site à accepter : ' . (get_config('core', 'sitepolicy') ?: 'aucune'));

cli_writeln('Champs demandés au formulaire');
foreach ($DB->get_records('user_info_field', null, 'sortorder') as $champ) {
    cli_writeln(sprintf('  %-28s %s, %s', $champ->name,
        $champ->required ? 'obligatoire' : 'facultatif',
        $champ->signup ? 'affiché à l\'inscription' : 'hors inscription'));
}

cli_writeln('Première connexion');
$plugin = $DB->get_record('config_plugins', ['plugin' => 'local_pftmh', 'name' => 'version']);
cli_writeln('  plugin d\'accès automatique : ' . ($plugin ? 'installé (version ' . $plugin->value . ')' : 'absent'));
$cohorte = $DB->get_record('cohort', ['idnumber' => 'tous-apprenants']);
cli_writeln('  cohorte cible : ' . ($cohorte ? '« ' . $cohorte->name . ' », '
    . $DB->count_records('cohort_members', ['cohortid' => $cohorte->id]) . ' membres' : 'absente'));

$modules = $DB->get_records_sql(
    'SELECT c.id, c.visible FROM {course} c JOIN {course_categories} cc ON cc.id = c.category
      WHERE ' . $DB->sql_like('cc.idnumber', '?'), ['PFTMH-B%']);
$avec = 0;
foreach ($modules as $m) {
    if ($DB->record_exists('enrol', ['courseid' => $m->id, 'enrol' => 'cohort',
            'status' => ENROL_INSTANCE_ENABLED])) {
        $avec++;
    }
}
cli_writeln(sprintf('  modules reliés à la cohorte : %d sur %d ; visibles : %d',
    $avec, count($modules), count(array_filter($modules, fn($m) => $m->visible))));

cli_writeln('Courriels');
cli_writeln('  serveur d\'envoi : ' . ($CFG->smtphosts ?: 'fonction mail() du serveur'));
cli_writeln('  adresse d\'expéditeur : ' . ($CFG->noreplyaddress ?? 'non définie'));
