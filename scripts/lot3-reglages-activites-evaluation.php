<?php
// Lot 3 — Réglages des activités et de l'évaluation (valeurs par défaut du site).
//
// Décisions du 16/09/2026 (voir JOURNAL-INSTALLATION.md, lot 3) :
//   P1 lecteur Vimeo activé en plus de YouTube ;
//   P4 achèvement par défaut des activités ;
//   P5 notes sur 20, total du cours en moyenne pondérée ;
//   P6 quiz : correction immédiate et note sur 20 par défaut ;
//   P7 devoirs : correcteurs prévenus, fichier de retour, nouvelle remise jusqu'à validation.
// (P2 sous-titres VTT : aucun réglage ; P3 types H5P : tâche planifiée lancée à part ;
//  P8 modèles de questionnaires : script lot3-modeles-questionnaires.php.)
//
// Chaque changement est tracé dans le journal de configuration Moodle. Idempotent.
//
// Usage : docker exec mooc_php php /var/www/scripts/lot3-reglages-activites-evaluation.php

define('CLI_SCRIPT', true);
require('/var/www/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->libdir . '/completionlib.php');
require_once($CFG->dirroot . '/mod/assign/locallib.php');

/**
 * Règle une valeur de configuration et la trace si elle change.
 */
function reglage(string $plugin, string $name, $value): void {
    $current = get_config($plugin === 'core' ? 'core' : $plugin, $name);
    if ((string) $current === (string) $value) {
        cli_writeln("  = $plugin/$name = $value");
        return;
    }
    set_config($name, $value, $plugin === 'core' ? null : $plugin);
    add_to_config_log($name, $current === false ? null : $current, $value, $plugin === 'core' ? null : $plugin);
    cli_writeln("  → $plugin/$name : '" . ($current === false ? '' : $current) . "' -> '$value'");
}

// P1 — Lecteur Vimeo.
cli_writeln('P1 — Lecteurs multimédia');
$enabled = \core\plugininfo\media::get_enabled_plugins();
if (!isset($enabled['vimeo'])) {
    \core\plugininfo\media::enable_plugin('vimeo', 1);
    cli_writeln('  → media_vimeo activé');
} else {
    cli_writeln('  = media_vimeo déjà activé');
}
cli_writeln('  Ordre : ' . get_config('core', 'media_plugins_sortorder'));

// P4 — Achèvement par défaut des activités (niveau site).
cli_writeln('P4 — Achèvement par défaut des activités');
$modids = $DB->get_records_menu('modules', null, '', 'name, id');
$defaults = [
    // Consultation.
    'page'        => ['completion' => COMPLETION_TRACKING_AUTOMATIC, 'completionview' => COMPLETION_VIEW_REQUIRED],
    'resource'    => ['completion' => COMPLETION_TRACKING_AUTOMATIC, 'completionview' => COMPLETION_VIEW_REQUIRED],
    'url'         => ['completion' => COMPLETION_TRACKING_AUTOMATIC, 'completionview' => COMPLETION_VIEW_REQUIRED],
    'book'        => ['completion' => COMPLETION_TRACKING_AUTOMATIC, 'completionview' => COMPLETION_VIEW_REQUIRED],
    // Obtention d'une note.
    'quiz'        => ['completion' => COMPLETION_TRACKING_AUTOMATIC, 'completionusegrade' => 1],
    'h5pactivity' => ['completion' => COMPLETION_TRACKING_AUTOMATIC, 'completionusegrade' => 1],
    // SCORM terminé (statut « completed » ou « passed » : 4 + 2).
    'scorm'       => ['completion' => COMPLETION_TRACKING_AUTOMATIC, 'completionstatusrequired' => 6],
    // Remise / envoi.
    'assign'      => ['completion' => COMPLETION_TRACKING_AUTOMATIC, 'completionsubmit' => 1],
    'feedback'    => ['completion' => COMPLETION_TRACKING_AUTOMATIC, 'completionsubmit' => 1],
];
$manager = new \core_completion\manager(SITEID);
foreach ($defaults as $modname => $rule) {
    if (!isset($modids[$modname])) {
        cli_writeln("  ! module $modname absent");
        continue;
    }
    $data = (object) (['id' => SITEID, 'modids' => [$modids[$modname]]] + $rule);
    $hascustom = (bool) array_diff_key($rule, array_flip(['completion', 'completionview', 'completionusegrade']));
    $manager->apply_default_completion($data, $hascustom);
    // apply_default_completion() recopie la liste technique « modids » dans les règles
    // personnalisées : on la retire pour ne garder que la règle d'achèvement.
    $row = $DB->get_record('course_completion_defaults', ['course' => SITEID, 'module' => $modids[$modname]]);
    if ($row && $row->customrules && ($custom = json_decode($row->customrules, true)) && isset($custom['modids'])) {
        unset($custom['modids']);
        $DB->set_field('course_completion_defaults', 'customrules', $custom ? json_encode($custom) : null, ['id' => $row->id]);
    }
    cli_writeln("  → $modname : " . json_encode($rule));
}

// P5 — Notes.
cli_writeln('P5 — Notes');
reglage('core', 'gradepointdefault', 20);
reglage('core', 'grade_aggregation', GRADE_AGGREGATE_WEIGHTED_MEAN);
// Une épreuve pas encore passée compte pour zéro dans la note du module (13/10/2026). Avec le
// défaut de Moodle (« agréger seulement les notes non vides »), le QCM seul suffisait à valider un
// module sans l'étude de cas, alors que le catalogue exige les deux parties.
reglage('core', 'grade_aggregateonlygraded', 0);
$visible = explode(',', (string) get_config('core', 'grade_aggregations_visible'));
if (!in_array((string) GRADE_AGGREGATE_WEIGHTED_MEAN, $visible, true)) {
    $visible[] = GRADE_AGGREGATE_WEIGHTED_MEAN;
    reglage('core', 'grade_aggregations_visible', implode(',', array_filter($visible, 'strlen')));
}

// P6 — Quiz.
cli_writeln('P6 — Quiz');
reglage('quiz', 'preferredbehaviour', 'immediatefeedback');
reglage('quiz', 'maximumgrade', 20);

// P7 — Devoirs.
cli_writeln('P7 — Devoirs');
reglage('assign', 'sendnotifications', 1);
reglage('assignfeedback_file', 'default', 1);
reglage('assign', 'attemptreopenmethod', ASSIGN_ATTEMPT_REOPEN_METHOD_UNTILPASS);
reglage('assign', 'maxattempts', ASSIGN_UNLIMITED_ATTEMPTS);

purge_all_caches();
cli_writeln('Terminé.');
