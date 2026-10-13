<?php
// Décrit la mécanique en place sur le cours de test TEST-LOT3 : inscription par cohorte,
// attestation, badge, règles d'achèvement. Sert de modèle pour l'appliquer aux 31 modules.
// Lecture seule.
//
// Usage : docker exec mooc_php php /var/www/scripts/lot7-modele-cours-test.php [raccourci]

define('CLI_SCRIPT', true);
require('/var/www/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->libdir . '/enrollib.php');
require_once($CFG->libdir . '/badgeslib.php');
require_once($CFG->libdir . '/completionlib.php');

$raccourci = $argv[1] ?? 'TEST-LOT3';
$course = $DB->get_record('course', ['shortname' => $raccourci], '*', MUST_EXIST);
cli_writeln("Cours : {$course->fullname}");
cli_writeln('  achèvement activé : ' . ($course->enablecompletion ? 'oui' : 'non'));

cli_writeln('Inscriptions');
foreach (enrol_get_instances($course->id, false) as $i) {
    if ($i->enrol === 'cohort') {
        $cohorte = $DB->get_record('cohort', ['id' => $i->customint1]);
        $role = $DB->get_record('role', ['id' => $i->roleid]);
        cli_writeln(sprintf('  cohorte « %s » → rôle %s (%s), statut %s',
            $cohorte->name ?? '?', $role->shortname ?? '?', $role->name ?? '',
            $i->status == ENROL_INSTANCE_ENABLED ? 'active' : 'désactivée'));
    }
}

cli_writeln('Activités de certificat');
foreach ($DB->get_records('customcert', ['course' => $course->id]) as $cert) {
    $modele = $DB->get_record('customcert_templates', ['id' => $cert->templateid]);
    $pages = $DB->count_records('customcert_pages', ['templateid' => $cert->templateid]);
    $cm = get_coursemodule_from_instance('customcert', $cert->id, $course->id);
    cli_writeln(sprintf('  « %s » — modèle #%d, %d page(s), achèvement : %s, délai %s',
        $cert->name, $cert->templateid, $pages,
        ['aucun', 'manuel', 'automatique'][$cm->completion] ?? $cm->completion,
        $cert->requiredtime ? $cert->requiredtime . ' min' : 'aucun'));
}

cli_writeln('Critères d\'achèvement du cours');
foreach ($DB->get_records('course_completion_criteria', ['course' => $course->id]) as $c) {
    $details = [];
    foreach (['criteriatype', 'module', 'moduleinstance', 'gradepass', 'timeend'] as $champ) {
        if (!empty($c->$champ)) {
            $details[] = "$champ={$c->$champ}";
        }
    }
    cli_writeln('  ' . implode(' · ', $details));
}

cli_writeln('Badges du cours');
foreach ($DB->get_records('badge', ['courseid' => $course->id]) as $b) {
    $criteres = [];
    foreach ($DB->get_records('badge_criteria', ['badgeid' => $b->id]) as $crit) {
        $params = $DB->get_records('badge_criteria_param', ['critid' => $crit->id]);
        $criteres[] = $crit->criteriatype . '(' . implode(',', array_map(
            fn($p) => $p->name . '=' . $p->value, $params)) . ')';
    }
    cli_writeln(sprintf('  « %s » — statut %d, critères : %s', $b->name, $b->status,
        implode(' ; ', $criteres) ?: 'aucun'));
}

cli_writeln('Note de passage (12/20) sur les activités notées');
foreach ($DB->get_records('grade_items', ['courseid' => $course->id]) as $gi) {
    if ($gi->gradepass > 0) {
        cli_writeln(sprintf('  %-40s passage à %.2f / %.2f', $gi->itemname ?: $gi->itemtype,
            $gi->gradepass, $gi->grademax));
    }
}
