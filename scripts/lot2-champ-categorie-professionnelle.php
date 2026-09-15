<?php
// Lot 2 — Options du champ de profil « Catégorie professionnelle ».
//
// Options reprises du public cible du catalogue de formation PFTMH (§2, « Public cible »),
// dans l'ordre du catalogue. Les autres propriétés du champ (obligatoire, visibilité,
// affichage à l'inscription) ne sont pas modifiées.
//
// Refuse de s'exécuter si des comptes ont une valeur qui ne figurerait plus dans la liste.
// Idempotent.
//
// Usage : docker exec mooc_php php /var/www/scripts/lot2-champ-categorie-professionnelle.php

define('CLI_SCRIPT', true);
require('/var/www/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');

$options = [
    'Techniciens de maintenance hospitalière',
    'Techniciens supérieurs biomédicaux',
    'Ingénieurs biomédicaux',
    'Électrotechniciens hospitaliers',
    'Électromécaniciens en milieu de santé',
    'Techniciens polyvalents de maintenance (TPM)',
];

$field = $DB->get_record('user_info_field', ['shortname' => 'categorieprofessionnelle'], '*', MUST_EXIST);
$new = implode("\n", $options);

if (str_replace("\r", '', $field->param1) === $new) {
    cli_writeln('Options déjà à jour.');
    exit(0);
}

[$notin, $params] = $DB->get_in_or_equal($options, SQL_PARAMS_NAMED, 'opt', false);
$orphans = $DB->count_records_select('user_info_data',
    "fieldid = :fieldid AND data <> '' AND data $notin", ['fieldid' => $field->id] + $params);
if ($orphans) {
    cli_error("$orphans compte(s) ont une valeur absente de la nouvelle liste : mise à jour annulée.");
}

$DB->set_field('user_info_field', 'param1', $new, ['id' => $field->id]);
cli_writeln("Options de « {$field->name} » :");
foreach ($options as $option) {
    cli_writeln("  - $option");
}
