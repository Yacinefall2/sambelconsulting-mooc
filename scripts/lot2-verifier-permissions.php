<?php
// Lot 2 — Matrice de vérification des permissions par rôle.
//
// Interroge has_capability() pour chaque compte de test (voir lot2-comptes-test-roles.php)
// sur les capacités qui comptent pour la plateforme. Lecture seule.
//
// Usage : docker exec mooc_php php /var/www/scripts/lot2-verifier-permissions.php

define('CLI_SCRIPT', true);
require('/var/www/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');

$course = $DB->get_record('course', ['shortname' => 'GABARIT-ADDIE-01'], '*', MUST_EXIST);
$ctx = [
    'cours' => context_course::instance($course->id),
    'site'  => context_system::instance(),
];

$users = [
    'Apprenant'    => 'apprenant.test',
    'Tuteur'       => 'tuteur.test',
    'Formateur'    => 'formateur.test',
    'Gestionnaire' => 'gestionnaire.test',
];

$caps = [
    'Suivre le cours' => [
        ['moodle/course:view', 'cours', 'Voir le cours sans y être inscrit'],
        ['moodle/course:viewparticipants', 'cours', 'Voir la liste des participants'],
        ['moodle/site:viewuseridentity', 'cours', 'Voir les e-mails des participants'],
        ['moodle/site:sendmessage', 'site', 'Envoyer des messages privés'],
    ],
    'Contenu' => [
        ['moodle/course:update', 'cours', 'Modifier les paramètres du cours'],
        ['moodle/course:manageactivities', 'cours', 'Ajouter / modifier des activités'],
        ['moodle/course:viewhiddenactivities', 'cours', 'Voir les activités cachées'],
        ['moodle/backup:backupcourse', 'cours', 'Sauvegarder le cours'],
        ['moodle/restore:restorecourse', 'cours', 'Restaurer un cours'],
    ],
    'Inscriptions et droits' => [
        ['enrol/manual:enrol', 'cours', 'Inscrire des utilisateurs'],
        ['enrol/manual:unenrol', 'cours', 'Désinscrire des utilisateurs'],
        ['moodle/course:enrolconfig', 'cours', 'Configurer les méthodes d\'inscription'],
        ['moodle/role:assign', 'cours', 'Attribuer des rôles dans le cours'],
        ['moodle/role:override', 'cours', 'Modifier les permissions dans le cours'],
    ],
    'Suivi et évaluation' => [
        ['report/progress:view', 'cours', 'Rapport de progression (achèvement d\'activités)'],
        ['report/completion:view', 'cours', 'Rapport d\'achèvement du cours'],
        ['report/log:view', 'cours', 'Journaux du cours (derniers accès)'],
        ['moodle/course:markcomplete', 'cours', 'Valider manuellement l\'achèvement'],
        ['moodle/course:overridecompletion', 'cours', 'Forcer l\'achèvement d\'une activité'],
        ['moodle/grade:viewall', 'cours', 'Voir les notes de tous'],
        ['moodle/grade:edit', 'cours', 'Modifier les notes'],
        ['mod/assign:grade', 'cours', 'Corriger les devoirs (projets finaux)'],
        ['mod/quiz:viewreports', 'cours', 'Voir les résultats des quiz'],
        ['moodle/analytics:listinsights', 'cours', 'Recevoir les alertes d\'inactivité'],
    ],
    'Forums' => [
        ['mod/forum:addnews', 'cours', 'Publier dans le forum Annonces'],
        ['mod/forum:editanypost', 'cours', 'Modifier le message d\'un autre'],
        ['mod/forum:deleteanypost', 'cours', 'Supprimer le message d\'un autre'],
    ],
    'Certification' => [
        ['moodle/badges:awardbadge', 'cours', 'Décerner un badge manuellement'],
        ['moodle/badges:createbadge', 'cours', 'Créer un badge'],
    ],
    'Administration de la plateforme' => [
        ['moodle/user:create', 'site', 'Créer des comptes'],
        ['tool/uploaduser:upload', 'site', 'Importer des comptes par CSV'],
        ['moodle/user:update', 'site', 'Modifier les comptes'],
        ['moodle/cohort:manage', 'site', 'Gérer les cohortes'],
        ['moodle/course:create', 'site', 'Créer des cours'],
        ['moodle/category:manage', 'site', 'Gérer les catégories'],
        ['moodle/site:viewreports', 'site', 'Voir les rapports du site'],
        ['moodle/reportbuilder:edit', 'site', 'Créer des rapports personnalisés'],
        ['moodle/role:manage', 'site', 'Définir les rôles'],
        ['moodle/site:config', 'site', 'Configurer le site'],
    ],
];

$ids = [];
foreach ($users as $label => $username) {
    $ids[$label] = $DB->get_field('user', 'id', ['username' => $username, 'deleted' => 0], MUST_EXIST);
}

$line = str_pad('', 52) . implode('', array_map(fn($l) => str_pad($l, 14), array_keys($users)));
foreach ($caps as $group => $rows) {
    cli_writeln("\n== $group");
    cli_writeln($line);
    foreach ($rows as [$cap, $level, $desc]) {
        $cells = '';
        foreach ($ids as $id) {
            $cells .= str_pad(has_capability($cap, $ctx[$level], $id, false) ? 'oui' : '-', 14);
        }
        cli_writeln(str_pad(mb_strimwidth($desc, 0, 50), 52 + strlen($desc) - mb_strlen($desc)) . $cells);
    }
}
