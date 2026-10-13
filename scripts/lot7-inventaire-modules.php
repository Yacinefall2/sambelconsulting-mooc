<?php
// Inventaire de ce que contient chaque module : sections, ressources en ligne, activités,
// attestation, badge. Montre ce qui est posé et ce qui manque encore.
// Lecture seule.
//
// Usage : docker exec mooc_php php /var/www/scripts/lot7-inventaire-modules.php

define('CLI_SCRIPT', true);
require('/var/www/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');

$cours = $DB->get_records_sql(
    'SELECT c.id, c.shortname, c.fullname, c.visible, cc.name AS bloc
       FROM {course} c JOIN {course_categories} cc ON cc.id = c.category
      WHERE ' . $DB->sql_like('cc.idnumber', '?') . ' AND c.shortname <> ?
      ORDER BY cc.idnumber, c.shortname', ['PFTMH-%', 'PFTMH-MODELES']);

cli_writeln(sprintf('%-6s %-44s %7s %9s %9s %8s %6s', 'Code', 'Module', 'Thèmes', 'Liens', 'Activités',
    'Attest.', 'Badge'));

$sansliens = [];
foreach ($cours as $c) {
    // Thèmes : sections nommées « Thème … »
    $themes = $DB->count_records_select('course_sections',
        'course = ? AND ' . $DB->sql_like('name', '?'), [$c->id, 'Thème %']);

    // Liens dans la section Ressources.
    $ressources = $DB->get_record_sql(
        'SELECT summary FROM {course_sections} WHERE course = ? AND name = ?', [$c->id, 'Ressources']);
    $liens = $ressources ? substr_count($ressources->summary, '<a href=') : 0;
    if (!$liens) {
        $sansliens[] = $c->shortname;
    }

    // Activités hors attestation : c'est le contenu pédagogique proprement dit.
    $activites = $DB->count_records_sql(
        'SELECT COUNT(*) FROM {course_modules} cm JOIN {modules} m ON m.id = cm.module
          WHERE cm.course = ? AND m.name <> ?', [$c->id, 'customcert']);
    $attestation = $DB->record_exists('customcert', ['course' => $c->id]);
    $badge = $DB->record_exists('badge', ['courseid' => $c->id]);

    cli_writeln(sprintf('%-6s %-44s %7d %9d %9d %8s %6s', $c->shortname,
        mb_strimwidth(preg_replace('/^\S+ — /', '', $c->fullname), 0, 44, '…'),
        $themes, $liens, $activites, $attestation ? 'oui' : 'NON', $badge ? 'oui' : 'NON'));
}

cli_writeln('');
cli_writeln('Lecture : « Activités » compte les leçons, quiz et devoirs — hors attestation.');
cli_writeln('Aucun module n\'a encore de contenu pédagogique : c\'est l\'objet du lot 8.');
if ($sansliens) {
    cli_writeln('Sans ressource en ligne (le catalogue n\'en cite aucune) : ' . implode(', ', $sansliens));
}
