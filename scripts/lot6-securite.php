<?php
// Lot 6 (complément, audit du 13/10/2026) — Sécurité de la connexion.
//
// - Verrouillage d'un compte après 10 échecs de connexion en 30 minutes, pour 30 minutes : la
//   plateforme vise 5 000 comptes ; sans verrouillage, un mot de passe peut être essayé sans
//   limite (le réglage était resté à sa valeur d'installation, 0).
// - Rappel des points qui ne se règlent qu'en production (voir PROCEDURE-DEPLOIEMENT.md) :
//   compte administrateur nommé autrement que « admin », adresse de support du programme ;
//   reCAPTCHA seulement si l'inscription en ligne est rouverte.
//
// Idempotent. Usage : docker exec mooc_php php /var/www/scripts/lot6-securite.php

define('CLI_SCRIPT', true);
require('/var/www/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');

function reglage(?string $plugin, string $name, $value): void {
    $actuel = get_config($plugin ?? 'core', $name);
    if ((string) $actuel === (string) $value) {
        cli_writeln("  = $name : $value");
        return;
    }
    set_config($name, $value, $plugin);
    cli_writeln("  → $name : '$actuel' -> '$value'");
}

cli_writeln('Sécurité de la connexion');
reglage(null, 'lockoutthreshold', 10);
reglage(null, 'lockoutwindow', 1800);
reglage(null, 'lockoutduration', 1800);

// Vérifications en lecture seule : ce qui reste à faire avant la mise en ligne.
$admins = explode(',', (string) $CFG->siteadmins);
foreach ($admins as $id) {
    if ($DB->get_field('user', 'username', ['id' => (int) $id]) === 'admin') {
        cli_problem('  ! un administrateur s\'appelle encore « admin » : à renommer avant la mise en ligne');
    }
}
// reCAPTCHA ne protège que le formulaire de création de compte, fermé depuis le 14/10/2026.
if (get_config('core', 'registerauth') && empty(get_config('core', 'recaptchapublickey'))) {
    cli_writeln('  · inscription en ligne ouverte sans reCAPTCHA (clés à créer pour le domaine de production)');
}
cli_writeln('Terminé.');
