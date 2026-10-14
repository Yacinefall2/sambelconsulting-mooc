<?php
// Lot 5 — Messages personnalisés (textes validés le 18/09/2026, dans textes-messages-pftmh.php).
//
//   M1  e-mail de confirmation à la création de compte (bienvenue PFTMH, validé le 21/09/2026) et
//       e-mail d'envoi de l'attestation et du certificat : chaînes personnalisées en français
//       (personnalisation de la langue, pack fr_local)
//   M2  message de bienvenue et messages des badges posés sur les cours et badges existants
//       (cours de test) ; le script du lot 7 fait de même pour chaque module créé
//
// Idempotent. Usage : docker exec mooc_php php /var/www/scripts/lot5-messages.php

define('CLI_SCRIPT', true);
require('/var/www/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->dirroot . '/admin/tool/customlang/locallib.php');
require_once($CFG->libdir . '/badgeslib.php');

set_exception_handler(function (Throwable $e) {
    cli_problem(get_class($e) . ' : ' . $e->getMessage() . (empty($e->debuginfo) ? '' : "\n" . $e->debuginfo));
    exit(1);
});

\core\session\manager::set_user(get_admin());
$textes = require(__DIR__ . '/textes-messages-pftmh.php');

// ---------------------------------------------------------------------------------------------
cli_writeln('M1 — E-mails de confirmation de compte, d\'attestation et de certificat (langue fr)');
if (!$DB->record_exists('tool_customlang', ['lang' => 'fr'])) {
    cli_writeln('  … chargement des chaînes françaises (quelques minutes la première fois)');
    tool_customlang_utils::checkout('fr');
}
$modifie = false;
foreach (['core' => $textes['confirmation'] + $textes['expediteur'],
          'mod_customcert' => $textes['certificat']] as $composant => $chaines) {
    $componentid = $DB->get_field('tool_customlang_components', 'id', ['name' => $composant], MUST_EXIST);
    foreach ($chaines as $stringid => $texte) {
        $record = $DB->get_record('tool_customlang', ['lang' => 'fr', 'componentid' => $componentid,
            'stringid' => $stringid], '*', MUST_EXIST);
        if ($record->local === $texte) {
            cli_writeln("  = $composant/$stringid");
            continue;
        }
        $DB->update_record('tool_customlang', (object) ['id' => $record->id, 'local' => $texte, 'modified' => 1,
            'timecustomized' => time()]);
        cli_writeln("  → $composant/$stringid");
        $modifie = true;
    }
}
if ($modifie) {
    tool_customlang_utils::checkin('fr');
    cli_writeln('  → pack fr_local enregistré');
}

// ---------------------------------------------------------------------------------------------
cli_writeln('M2 — Bienvenue et badges (cours et badges existants)');
// Texte personnalisé (customtext1) des inscriptions manuelles et des auto-inscriptions ; l'envoi
// lui-même reste réglé par le défaut du site (activé, expéditeur = contact du cours).
foreach ($DB->get_records_select('enrol', "enrol IN ('manual', 'self') AND courseid <> ?", [SITEID]) as $instance) {
    if ($instance->customtext1 === $textes['bienvenue']) {
        continue;
    }
    $DB->update_record('enrol', (object) ['id' => $instance->id, 'customtext1' => $textes['bienvenue'],
        'timemodified' => time()]);
    cli_writeln("  → bienvenue : cours {$instance->courseid}, inscription {$instance->enrol}");
}
foreach ($DB->get_records('badge') as $badge) {
    $cours = $badge->courseid ? $DB->get_field('course', 'shortname', ['id' => $badge->courseid]) : '';
    $modele = $badge->type == BADGE_TYPE_SITE ? $textes['badge_certification']
        : (str_starts_with((string) $cours, 'MFF') ? $textes['badge_formateur'] : $textes['badge_module']);
    if ($badge->messagesubject === $modele['objet'] && $badge->message === $modele['message']) {
        cli_writeln("  = badge « {$badge->name} »");
        continue;
    }
    $DB->update_record('badge', (object) ['id' => $badge->id, 'messagesubject' => $modele['objet'],
        'message' => $modele['message'], 'timemodified' => time()]);
    cli_writeln("  → badge « {$badge->name} »");
}

purge_all_caches();
cli_writeln('Terminé.');
