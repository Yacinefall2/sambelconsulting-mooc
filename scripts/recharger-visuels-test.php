<?php
// Recharge les visuels sur les activités et badges de TEST après un changement graphique
// (couleurs de la charte, nouveaux badges, nouveaux fonds d'attestation).
//
// Les activités de certificat gardent une copie du modèle de site : recréer le modèle
// (lot4-certification.php --recreer-modeles) ne suffit pas, il faut recopier le modèle dans
// chaque activité. De même, l'image d'un badge est copiée à sa création.
//
// Ne concerne que les cours de test des lots 3 et 4 ; les modules du lot 7 seront créés avec les
// visuels à jour. Sans effet si les cours de test ont été supprimés.
//
// Usage : docker exec mooc_php php /var/www/scripts/recharger-visuels-test.php

define('CLI_SCRIPT', true);
require('/var/www/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->libdir . '/badgeslib.php');

\core\session\manager::set_user(get_admin());
$syscontext = context_system::instance();
$fs = get_file_storage();

cli_writeln('Certificats de test : modèle de site recopié dans chaque activité');
$modeles = [
    'Attestation de réussite du module' => 'PFTMH — Attestation de réussite du module',
    'Certificat de fin de programme' => 'PFTMH — Certificat de fin de programme',
];
foreach ($DB->get_records('customcert') as $cert) {
    $nom = trim($cert->name);
    if (!isset($modeles[$nom])) {
        continue;
    }
    $cible = new \mod_customcert\template($DB->get_record('customcert_templates', ['id' => $cert->templateid]));
    foreach ($DB->get_records('customcert_pages', ['templateid' => $cert->templateid]) as $page) {
        $cible->delete_page($page->id, false);
    }
    $source = new \mod_customcert\template($DB->get_record('customcert_templates',
        ['name' => $modeles[$nom], 'contextid' => $syscontext->id], '*', MUST_EXIST));
    $source->copy_to_template($cible);
    cli_writeln("  → « $nom » (cours {$cert->course}) rechargé");
}

cli_writeln('Badges de test : image remplacée');
$images = [BADGE_TYPE_COURSE => 'badge-module.png', BADGE_TYPE_SITE => 'badge-certification.png'];
foreach ($DB->get_records('badge') as $enreg) {
    $fichier = '/var/www/assets/badges/' . $images[$enreg->type];
    $badge = new \core_badges\badge($enreg->id);
    // badges_process_badge_image() supprime le fichier source : on lui donne une copie.
    $copie = make_request_directory() . '/' . basename($fichier);
    copy($fichier, $copie);
    badges_process_badge_image($badge, $copie);
    // Images « cuites » des badges déjà délivrés : supprimées pour être régénérées.
    $fs->delete_area_files($badge->get_context()->id, 'badges', 'userbadge', $enreg->id);
    foreach ($DB->get_records('badge_issued', ['badgeid' => $enreg->id]) as $delivre) {
        $fs->delete_area_files(context_user::instance($delivre->userid)->id, 'badges', 'userbadge', $enreg->id);
    }
    cli_writeln("  → badge « {$enreg->name} »");
}

purge_all_caches();
cli_writeln('Terminé. Rappel : une image de badge remplacée reste affichée jusqu\'à 1 h par le');
cli_writeln('navigateur, qui la garde en cache (Ctrl + F5 pour forcer).');
