<?php
// Lot 7 (suite) — Inscription, validation et certification des 31 cours du programme.
//
// Reproduit sur chaque module la mécanique éprouvée sur le cours de test TEST-LOT3 :
//
//   1. inscription par synchronisation de la cohorte « Tous les Apprenants », rôle Apprenant ;
//   2. note de passage du cours à 12/20 (seuil du catalogue, rappelé dans toutes les fiches) ;
//   3. achèvement du cours obtenu par cette note ;
//   4. attestation de réussite (mod_customcert), dans la section « Évaluation du module »,
//      visible à partir de 60 % — restriction masquée, l'apprenant ne voit l'activité
//      qu'une fois le module validé ;
//   5. badge du module, délivré automatiquement à l'achèvement du cours, avec les textes
//      de message validés le 18/09/2026 (scripts/textes-messages-pftmh.php).
//
// Idempotent : chaque élément n'est posé que s'il manque. Relancer le script est sans effet.
//
// Usage : docker exec mooc_php php /var/www/scripts/lot7-certification-cours.php
//         docker exec mooc_php php /var/www/scripts/lot7-certification-cours.php --verifier

define('CLI_SCRIPT', true);
require('/var/www/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->libdir . '/enrollib.php');
require_once($CFG->libdir . '/gradelib.php');
require_once($CFG->libdir . '/badgeslib.php');
require_once($CFG->libdir . '/completionlib.php');
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/course/modlib.php');
require_once($CFG->dirroot . '/enrol/cohort/locallib.php');
require_once($CFG->dirroot . '/completion/criteria/completion_criteria_grade.php');

set_exception_handler(function (Throwable $e) {
    cli_problem(get_class($e) . ' : ' . $e->getMessage() . (empty($e->debuginfo) ? '' : "\n" . $e->debuginfo));
    exit(1);
});

\core\session\manager::set_user(get_admin());
$verifier = in_array('--verifier', $argv, true);
$textes = require('/var/www/scripts/textes-messages-pftmh.php');
$modules = json_decode(file_get_contents('/var/www/scripts/modules-pftmh.json'), true, 512, JSON_THROW_ON_ERROR);

$syscontext = context_system::instance();
$fs = get_file_storage();

$cohorte = $DB->get_record('cohort', ['name' => 'Tous les Apprenants'], '*', MUST_EXIST);
$roleapprenant = $DB->get_record('role', ['shortname' => 'student'], '*', MUST_EXIST);
$plugincohorte = enrol_get_plugin('cohort');
$modulecustomcert = $DB->get_field('modules', 'id', ['name' => 'customcert'], MUST_EXIST);
$modelesite = $DB->get_record('customcert_templates',
    ['name' => 'PFTMH — Attestation de réussite du module', 'contextid' => $syscontext->id], '*', MUST_EXIST);

cli_writeln('Cohorte « ' . $cohorte->name . ' » : '
    . $DB->count_records('cohort_members', ['cohortid' => $cohorte->id]) . ' membres');
cli_writeln('Rôle attribué : ' . $roleapprenant->name);
if ($verifier) {
    cli_writeln('Mode vérification : rien n\'est écrit.');
}

$bilan = ['inscription' => 0, 'note' => 0, 'achevement' => 0, 'attestation' => 0, 'badge' => 0];

foreach ($modules as $module) {
    $course = $DB->get_record('course', ['shortname' => $module['code']]);
    if (!$course) {
        cli_problem('  cours absent : ' . $module['code']);
        continue;
    }
    $faits = [];

    // ------------------------------------------------------------------ 1. Inscription par cohorte
    $instance = null;
    foreach (enrol_get_instances($course->id, false) as $i) {
        if ($i->enrol === 'cohort' && (int) $i->customint1 === (int) $cohorte->id) {
            $instance = $i;
        }
    }
    // Les 4 modules de formation de formateurs (MFF) s'adressent à un autre public que les
    // techniciens (décision du 17/09, journal lot 5) : la cohorte des apprenants n'y est pas
    // inscrite, et une synchronisation posée par erreur est retirée (audit du 13/10/2026).
    if (str_starts_with($module['code'], 'MFF')) {
        if ($instance) {
            if (!$verifier) {
                $plugincohorte->delete_instance($instance);
            }
            $faits[] = 'apprenants retirés (module de formateurs)';
        }
    } else if (!$instance) {
        if (!$verifier) {
            $plugincohorte->add_instance($course, [
                'customint1' => $cohorte->id,
                'roleid' => $roleapprenant->id,
                'customint2' => 0,          // pas de groupe
                'status' => ENROL_INSTANCE_ENABLED,
            ]);
            enrol_cohort_sync(new null_progress_trace(), $course->id);
        }
        $bilan['inscription']++;
        $faits[] = 'inscription';
    }

    // ------------------------------------------------------------------ 2. Note de passage 12/20
    $item = grade_item::fetch_course_item($course->id);
    if ((float) $item->gradepass !== 12.0) {
        if (!$verifier) {
            $item->gradepass = 12.0;
            $item->update();
        }
        $bilan['note']++;
        $faits[] = 'note de passage';
    }

    // Une épreuve pas encore passée compte pour zéro (13/10/2026) : sinon la moyenne ne porte que
    // sur les épreuves notées, et le QCM seul valide le module sans l'étude de cas.
    $categorie = grade_category::fetch_course_category($course->id);
    if ((int) $categorie->aggregateonlygraded !== 0) {
        if (!$verifier) {
            $categorie->aggregateonlygraded = 0;
            $categorie->update();
            grade_regrade_final_grades($course->id);
        }
        $faits[] = 'épreuves non passées comptées pour zéro';
    }

    // ------------------------------------------------------------------ 3. Achèvement sur la note
    $critere = $DB->record_exists('course_completion_criteria',
        ['course' => $course->id, 'criteriatype' => COMPLETION_CRITERIA_TYPE_GRADE]);
    if (!$critere) {
        if (!$verifier) {
            // update_config() attend une variable (passage par référence).
            $config = (object) [
                'id' => $course->id,
                'criteria_grade' => 1,
                'criteria_grade_value' => 12,
            ];
            (new completion_criteria_grade())->update_config($config);
        }
        $bilan['achevement']++;
        $faits[] = 'achèvement';
    }

    // ------------------------------------------------------------------ 4. Attestation de réussite
    $nomattestation = 'Attestation de réussite du module';
    $attestation = $DB->get_record('customcert', ['course' => $course->id, 'name' => $nomattestation]);
    if (!$attestation) {
        if (!$verifier) {
            // Section « Évaluation du module » : l'avant-dernière du cours.
            $derniere = (int) $DB->get_field_sql(
                'SELECT MAX(section) FROM {course_sections} WHERE course = ?', [$course->id]);
            $section = $derniere - 1;

            // Restriction : au moins 60 % (12/20) sur la note du cours ; masquée aux apprenants.
            $restriction = json_encode([
                'op' => '&',
                'c' => [['type' => 'grade', 'id' => (int) $item->id, 'min' => 60]],
                'showc' => [false],
            ]);

            $info = add_moduleinfo((object) [
                'modulename' => 'customcert',
                'module' => $modulecustomcert,
                'course' => $course->id,
                'section' => $section,
                'name' => $nomattestation,
                'intro' => '<p>Votre attestation de réussite, délivrée dès que le module est validé '
                    . 'à 12/20. Elle vous est aussi envoyée par courriel.</p>',
                'introformat' => FORMAT_HTML,
                'visible' => 1,
                'emailstudents' => 1,
                'emailteachers' => 0,
                'emailothers' => '',
                'verifyany' => 1,
                'requiredtime' => 0,
                'deliveryoption' => 'I',
                'protection' => [],
                'availability' => $restriction,
                'completion' => COMPLETION_TRACKING_NONE,
            ], $course);

            // Le modèle de site remplace les pages créées par défaut.
            $cible = new \mod_customcert\template(
                $DB->get_record('customcert_templates', ['id' => $DB->get_field('customcert', 'templateid',
                    ['id' => $info->instance])], '*', MUST_EXIST));
            foreach ($DB->get_records('customcert_pages', ['templateid' => $cible->get_id()]) as $page) {
                $cible->delete_page($page->id, false);
            }
            (new \mod_customcert\template($modelesite))->copy_to_template($cible);
        }
        $bilan['attestation']++;
        $faits[] = 'attestation';
    }

    // ------------------------------------------------------------------ 5. Badge du module
    $nombadge = $course->fullname;
    if (!$DB->record_exists('badge', ['courseid' => $course->id])) {
        if (!$verifier) {
            $maintenant = time();
            $badgeid = $DB->insert_record('badge', (object) [
                'name' => $nombadge,
                'description' => 'Badge délivré à la validation du module « ' . $module['titre']
                    . ' » (' . ($module['duree_fiche'] ?? $module['duree_themes']) . ' h) du Programme de '
                    . 'Formation des Techniciens de Maintenance Hospitalière, avec une note d\'au moins 12/20.',
                'timecreated' => $maintenant,
                'timemodified' => $maintenant,
                'usercreated' => $USER->id,
                'usermodified' => $USER->id,
                'issuername' => get_config('core', 'badges_defaultissuername'),
                'issuerurl' => $CFG->wwwroot,
                'issuercontact' => get_config('core', 'badges_defaultissuercontact'),
                'expiredate' => null,
                'expireperiod' => null,
                'type' => BADGE_TYPE_COURSE,
                'courseid' => $course->id,
                'messagesubject' => $textes['badge_module']['objet'],
                'message' => $textes['badge_module']['message'],
                'attachment' => 1,
                'notification' => BADGE_MESSAGE_ALWAYS,
                'status' => BADGE_STATUS_INACTIVE,
                'version' => '',
                'language' => 'fr',
                'imageauthorname' => 'Groupe Sambel Consulting',
                'imageauthoremail' => '',
                'imageauthorurl' => '',
                'imagecaption' => 'Badge de module validé du PFTMH',
            ]);

            $badge = new \core_badges\badge($badgeid);

            // badges_process_badge_image() supprime le fichier source : on lui donne une copie.
            $copie = make_request_directory() . '/badge-module.png';
            copy('/var/www/assets/badges/badge-module.png', $copie);
            badges_process_badge_image($badge, $copie);

            // Conditions : achèvement du cours (le même mécanisme que sur le cours de test).
            $global = award_criteria::build(['criteriatype' => BADGE_CRITERIA_TYPE_OVERALL, 'badgeid' => $badgeid]);
            $global->save(['agg' => BADGE_CRITERIA_AGGREGATION_ANY]);
            $parcours = award_criteria::build(['criteriatype' => BADGE_CRITERIA_TYPE_COURSE, 'badgeid' => $badgeid]);
            $parcours->save(['agg' => BADGE_CRITERIA_AGGREGATION_ANY, 'course_' . $course->id => $course->id]);

            $badge->set_status(BADGE_STATUS_ACTIVE_LOCKED);
        }
        $bilan['badge']++;
        $faits[] = 'badge';
    }

    cli_writeln(sprintf('  %s %-5s %s', $faits ? '→' : '=', $module['code'],
        $faits ? implode(', ', $faits) : 'déjà en place'));
}

cli_writeln(sprintf('Bilan : %d inscriptions, %d notes de passage, %d achèvements, %d attestations, %d badges',
    $bilan['inscription'], $bilan['note'], $bilan['achevement'], $bilan['attestation'], $bilan['badge'])
    . ($verifier ? ' (à poser)' : ' posés'));

if (!$verifier) {
    purge_all_caches();
}
cli_writeln('Terminé.');
