<?php
// Lot 6 — Application mobile Moodle (caractéristiques MOOC §2 et §3.5 : iOS/Android, accès hors
// ligne aux cours, notifications ; cahier des charges §6.4).
//
//   M1  services web activés et service « Moodle Mobile » autorisé (sans cela, l'application ne
//       peut pas se connecter au site)
//   M2  téléchargement des contenus de cours pour consultation hors ligne, activé par défaut pour
//       les nouveaux cours (contenus téléchargeables du catalogue : supports, fiches, guides)
//
// Les notifications « push » demandent en plus l'enregistrement du site sur moodle.net depuis une
// adresse publique : à faire au lot 9, une fois le domaine en ligne.
//
// Idempotent. Usage : docker exec mooc_php php /var/www/scripts/lot6-mobile.php

define('CLI_SCRIPT', true);
require('/var/www/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');

\core\session\manager::set_user(get_admin());

function reglage(?string $plugin, string $name, $value): void {
    $current = get_config($plugin ?? 'core', $name);
    if ((string) $current === (string) $value) {
        cli_writeln('  = ' . ($plugin ?? 'core') . "/$name");
        return;
    }
    set_config($name, $value, $plugin);
    add_to_config_log($name, $current === false ? null : $current, $value, $plugin);
    cli_writeln('  → ' . ($plugin ?? 'core') . "/$name : '" . ($current === false ? '' : $current) . "' -> '$value'");
}

cli_writeln('M1 — Services web et application mobile');
reglage(null, 'enablewebservices', 1);
reglage(null, 'enablemobilewebservice', 1);
// Le réglage ne suffit pas : la page d'administration active aussi le service mobile, le
// protocole REST et le droit de l'utiliser (voir admin_setting_enablemobileservice). On fait
// de même ici, pour que le script produise exactement le même résultat que l'interface.
require_once($CFG->dirroot . '/webservice/lib.php');
$webservicemanager = new webservice();
$service = $webservicemanager->get_external_service_by_shortname(MOODLE_OFFICIAL_MOBILE_SERVICE);
if (!$service->enabled) {
    $service->enabled = 1;
    $webservicemanager->update_external_service($service);
    cli_writeln('  → service « Moodle Mobile » activé');
} else {
    cli_writeln('  = service « Moodle Mobile » actif');
}
$protocoles = empty($CFG->webserviceprotocols) ? [] : explode(',', $CFG->webserviceprotocols);
if (!in_array('rest', $protocoles, true)) {
    $protocoles[] = 'rest';
    reglage(null, 'webserviceprotocols', implode(',', $protocoles));
} else {
    cli_writeln('  = protocole REST actif');
}
// Droit d'utiliser le protocole REST pour les utilisateurs authentifiés (rôle par défaut).
assign_capability('webservice/rest:use', CAP_ALLOW, $CFG->defaultuserroleid, context_system::instance()->id, true);
cli_writeln('  → droit webservice/rest:use accordé aux utilisateurs authentifiés');

cli_writeln('M2 — Téléchargement des contenus pour le hors ligne');
reglage(null, 'downloadcoursecontentallowed', 1);
// Valeur par défaut des nouveaux cours (les cours des modules seront créés au lot 7).
reglage('moodlecourse', 'downloadcontentsitedefault', 1);

purge_all_caches();
cli_writeln('Terminé.');
