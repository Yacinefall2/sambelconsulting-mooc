<?php
// Réglages régionaux de la plateforme : Niger.
//
// Le catalogue de formation PFTMH et les caractéristiques MOOC situent le programme au Niger
// (MS/HP, CPDAS Ouallam, atelier de Dosso).
//
// - Fuseau horaire du site : Africa/Niamey (UTC+1).
// - Comptes ayant reçu l'ancien fuseau en dur (ex. import CSV) : remis sur « fuseau du site » (99).
// - Pays par défaut des nouveaux comptes : Niger (NE).
// Le choix du fuseau par l'utilisateur (forcetimezone) n'est pas modifié. Chaque changement est
// tracé dans le journal de configuration Moodle. Idempotent.
//
// Usage : docker exec mooc_php php /var/www/scripts/reglages-niger.php
//         [--timezone=Africa/Niamey] [--from=Africa/Dakar] [--country=NE]

define('CLI_SCRIPT', true);
require('/var/www/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');

[$options] = cli_get_params(['timezone' => 'Africa/Niamey', 'from' => 'Africa/Dakar', 'country' => 'NE']);

if (!in_array($options['timezone'], DateTimeZone::listIdentifiers(), true)) {
    cli_error("Fuseau inconnu : {$options['timezone']}");
}
if (!array_key_exists($options['country'], get_string_manager()->get_list_of_countries())) {
    cli_error("Code pays inconnu : {$options['country']}");
}

$settings = ['timezone' => $options['timezone'], 'country' => $options['country']];
foreach ($settings as $name => $value) {
    $old = (string) get_config('core', $name);
    if ($old === $value) {
        cli_writeln("$name = $value (déjà en place)");
        continue;
    }
    set_config($name, $value);
    add_to_config_log($name, $old, $value, 'core');
    cli_writeln("$name : '$old' -> '$value'");
}

$count = $DB->count_records('user', ['timezone' => $options['from'], 'deleted' => 0]);
if ($count) {
    $DB->set_field('user', 'timezone', '99', ['timezone' => $options['from'], 'deleted' => 0]);
    cli_writeln("$count compte(s) '{$options['from']}' -> '99' (fuseau du site)");
}

purge_all_caches();
