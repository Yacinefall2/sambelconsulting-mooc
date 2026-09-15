<?php
// Lot 2 — Permissions des rôles, alignées sur le cahier des charges et les caractéristiques MOOC.
//
// Règle appliquée (voir JOURNAL-INSTALLATION.md, lot 2) :
//   Cahier des charges §8.1 : « Administrateur Moodle — gestion utilisateurs, inscriptions,
//   droits d'accès ». Ces trois prérogatives sont retirées aux autres rôles. Pour tout le reste,
//   les documents ne disent rien de plus : les permissions natives de Moodle sont conservées.
//
// Ne retire que des autorisations (jamais de « Interdire ») au niveau du site : un rôle peut
// être remis à ses valeurs d'origine par Administration › Utilisateurs › Définition des rôles ›
// Réinitialiser. Les permissions de consultation et « sur soi-même » (modifier son profil,
// se désinscrire) sont conservées. Idempotent.
//
// Usage : docker exec mooc_php php /var/www/scripts/lot2-permissions-roles.php [--dry-run]

define('CLI_SCRIPT', true);
require('/var/www/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');

[$options] = cli_get_params(['dry-run' => false]);

// Rôles concernés : tous les rôles du projet sauf l'Administrateur (administrateur du site).
$roles = ['editingteacher' => 'Formateur', 'teacher' => 'Tuteur', 'student' => 'Apprenant', 'manager' => 'Gestionnaire'];

$families = [
    'Inscriptions' => function (string $cap): bool {
        return $cap === 'moodle/course:enrolconfig'
            || preg_match('~^enrol/[a-z_]+:(enrol|unenrol|config|manage|selectaslinked)$~', $cap);
    },
    'Droits d\'accès' => function (string $cap): bool {
        return in_array($cap, ['moodle/role:assign', 'moodle/role:manage', 'moodle/role:override',
            'moodle/role:safeoverride'], true);
    },
    'Gestion des utilisateurs' => function (string $cap): bool {
        return in_array($cap, ['moodle/user:create', 'moodle/user:update', 'moodle/user:delete',
            'moodle/user:editprofile', 'moodle/user:editmessageprofile', 'moodle/user:loginas',
            'moodle/site:uploadusers', 'tool/uploaduser:upload', 'moodle/cohort:manage',
            'moodle/cohort:assign'], true);
    },
];

$syscontext = context_system::instance();
foreach ($roles as $shortname => $label) {
    $roleid = $DB->get_field('role', 'id', ['shortname' => $shortname], MUST_EXIST);
    $allowed = $DB->get_fieldset_select('role_capabilities', 'capability',
        'roleid = ? AND contextid = ? AND permission = ?', [$roleid, $syscontext->id, CAP_ALLOW]);
    sort($allowed);

    cli_writeln("\n== $label ($shortname)");
    $count = 0;
    foreach ($families as $family => $matches) {
        $caps = array_values(array_filter($allowed, $matches));
        if (!$caps) {
            continue;
        }
        cli_writeln("  $family : " . implode(', ', $caps));
        foreach ($caps as $cap) {
            if (!$options['dry-run']) {
                unassign_capability($cap, $roleid, $syscontext->id);
            }
            $count++;
        }
    }
    cli_writeln('  → ' . ($count ? ($options['dry-run'] ? "$count à retirer" : "$count retirées") : 'rien à retirer'));
}
