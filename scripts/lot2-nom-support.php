<?php
// Lot 2 — Nom de support affiché en signature des e-mails de Moodle.
//
// Remplace la valeur de l'installation (« Admin Utilisateur ») par le nom de l'équipe.
// Idempotent.
//
// Usage : docker exec mooc_php php /var/www/scripts/lot2-nom-support.php [--name="..."]

define('CLI_SCRIPT', true);
require('/var/www/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');

[$options] = cli_get_params(['name' => "L'équipe Sambel Consulting"]);

$old = get_config('core', 'supportname');
if ($old === $options['name']) {
    cli_writeln("supportname = {$options['name']} (déjà en place)");
    exit(0);
}

set_config('supportname', $options['name']);
add_to_config_log('supportname', $old, $options['name'], 'core');
cli_writeln("supportname : '$old' -> '{$options['name']}'");
