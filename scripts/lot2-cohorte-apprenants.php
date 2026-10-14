<?php
// Lot 2 — Cohorte « Tous les Apprenants » (identifiant tous-apprenants).
//
// Le plugin local_pftmh y place chaque compte inscrit en ligne à sa première connexion ; les
// 27 modules et le cours de certification y sont rattachés par synchronisation de cohorte
// (lot7-certification-cours.php, lot8-certificat-global.php).
//
// Sur la plateforme de développement, la cohorte a été créée au lot 2 par l'import CSV. Ce script
// la crée sur une installation vierge, où rien d'autre ne le fait (audit du 13/10/2026).
// À lancer avant les scripts du lot 7. Idempotent : ne fait rien si la cohorte existe.
//
// Usage : docker exec mooc_php php /var/www/scripts/lot2-cohorte-apprenants.php

define('CLI_SCRIPT', true);
require('/var/www/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->dirroot . '/cohort/lib.php');

\core\session\manager::set_user(get_admin());

if ($cohorte = $DB->get_record('cohort', ['idnumber' => 'tous-apprenants'])) {
    cli_writeln("= cohorte « {$cohorte->name} » déjà présente ("
        . $DB->count_records('cohort_members', ['cohortid' => $cohorte->id]) . ' membres)');
    exit(0);
}

$id = cohort_add_cohort((object) [
    'contextid' => context_system::instance()->id,
    'name' => 'Tous les Apprenants',
    'idnumber' => 'tous-apprenants',
    'description' => 'Tous les apprenants inscrits au programme PFTMH. Alimentée automatiquement '
        . 'par l\'inscription en ligne (plugin local_pftmh).',
    'descriptionformat' => FORMAT_HTML,
    'visible' => 1,
]);
cli_writeln("→ cohorte « Tous les Apprenants » créée (id $id)");
