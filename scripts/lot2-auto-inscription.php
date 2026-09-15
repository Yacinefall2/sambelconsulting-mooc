<?php
// Lot 2 — Création de compte par l'apprenant, avec activation par e-mail.
//
// Caractéristiques MOOC, « Création de comptes » : inscription manuelle, auto-inscription ou
// import CSV par lot, activation par e-mail. Active la méthode « Auto-inscription par
// courriel » (auth_email) comme méthode de création de compte. Idempotent.
//
// Usage : docker exec mooc_php php /var/www/scripts/lot2-auto-inscription.php

define('CLI_SCRIPT', true);
require('/var/www/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->libdir . '/authlib.php');

if (!is_enabled_auth('email')) {
    cli_error("Le plugin d'authentification « email » doit être activé (Administration › Plugins › Authentification).");
}

$old = get_config('core', 'registerauth');
if ($old === 'email') {
    cli_writeln('registerauth = email (déjà activé)');
    exit(0);
}

set_config('registerauth', 'email');
add_to_config_log('registerauth', $old, 'email', 'core');
cli_writeln("registerauth : '$old' -> 'email'");
