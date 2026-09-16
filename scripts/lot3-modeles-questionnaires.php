<?php
// Lot 3 — Modèles de questionnaires du catalogue PFTMH (décision P8 du 16/09/2026).
//
// Crée (si absents) :
//   - une catégorie cachée « Administration de la plateforme » et un cours caché
//     « Modèles de la plateforme » (PFTMH-MODELES), réservé à l'administration ;
//   - deux questionnaires (activité Feedback) enregistrés comme modèles publics :
//       « PFTMH — Satisfaction à chaud (apprenant) »     catalogue §13.2, partie 1 (7 critères)
//       « PFTMH — Évaluation du formateur (anonyme) »    catalogue §13.3 (8 axes)
//     Chaque critère est noté de 1 à 5, suivi d'un commentaire libre.
// L'anonymat se règle sur l'activité ajoutée au cours (script de création des cours, lot 7).
// Idempotent : un modèle déjà présent (même nom) n'est pas recréé.
//
// Usage : docker exec mooc_php php /var/www/scripts/lot3-modeles-questionnaires.php

define('CLI_SCRIPT', true);
require('/var/www/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/course/modlib.php');
require_once($CFG->dirroot . '/mod/feedback/lib.php');
require_once($CFG->dirroot . '/mod/feedback/item/multichoicerated/lib.php');
require_once($CFG->dirroot . '/mod/feedback/item/textarea/lib.php');

\core\session\manager::set_user(get_admin());

$modeles = [
    'PFTMH — Satisfaction à chaud (apprenant)' => [
        'anonymous' => false,
        'intro' => 'Satisfaction à chaud, remplie par l\'apprenant en fin de module (catalogue PFTMH §13.2, partie 1). Note de 1 (faible) à 5 (excellent).',
        'items' => [
            'Adéquation du contenu du module aux besoins exprimés',
            'Clarté et qualité pédagogique du formateur',
            'Qualité des supports pédagogiques utilisés',
            'Pertinence et qualité des travaux pratiques',
            'Rythme et durée du module',
            'Utilité immédiate des compétences acquises pour mon poste',
            'Satisfaction générale',
        ],
    ],
    'PFTMH — Évaluation du formateur (anonyme)' => [
        'anonymous' => true,
        'intro' => 'Évaluation du formateur par les apprenants, en fin de module et de manière anonyme (catalogue PFTMH §13.3). Note de 1 (faible) à 5 (excellent).',
        'items' => [
            'Maîtrise technique du domaine enseigné',
            'Clarté des explications et qualité pédagogique',
            'Préparation des séances, ponctualité, respect du temps prévu',
            'Écoute, équité et capacité à motiver les apprenants',
            'Recours à des méthodes actives (démonstration, TP, étude de cas)',
            'Qualité du feedback donné pendant les travaux pratiques',
            'Gestion du groupe et capacité à s\'adapter aux niveaux hétérogènes',
            'Appréciation globale du formateur',
        ],
    ],
];

// Catégorie et cours cachés.
$cat = $DB->get_record('course_categories', ['idnumber' => 'PFTMH-ADMIN']);
if (!$cat) {
    $cat = core_course_category::create([
        'name' => 'Administration de la plateforme',
        'idnumber' => 'PFTMH-ADMIN',
        'description' => 'Éléments techniques réservés à l\'administration (modèles). Invisible pour les apprenants.',
        'visible' => 0,
    ]);
    cli_writeln("Catégorie créée : {$cat->name}");
}
$course = $DB->get_record('course', ['shortname' => 'PFTMH-MODELES']);
if (!$course) {
    $course = create_course((object) [
        'category' => $cat->id,
        'fullname' => 'Modèles de la plateforme',
        'shortname' => 'PFTMH-MODELES',
        'summary' => 'Cours technique caché : modèles réutilisés par les cours du programme PFTMH. Ne pas inscrire d\'apprenants.',
        'summaryformat' => FORMAT_HTML,
        'format' => 'topics',
        'numsections' => 1,
        'visible' => 0,
        'enablecompletion' => 0,
    ]);
    cli_writeln("Cours créé : {$course->fullname}");
}

// Affiche le détail d'une éventuelle erreur de base de données au lieu du seul message générique.
set_exception_handler(function (Throwable $e) {
    cli_problem(get_class($e) . ' : ' . $e->getMessage() . (empty($e->debuginfo) ? '' : "\n" . $e->debuginfo));
    exit(1);
});

$feedbackmodule = $DB->get_record('modules', ['name' => 'feedback'], '*', MUST_EXIST);
$valeurs = "1/1\n2/2\n3/3\n4/4\n5/5";

foreach ($modeles as $nom => $def) {
    if ($DB->record_exists('feedback_template', ['name' => $nom])) {
        cli_writeln("Modèle déjà présent : $nom");
        continue;
    }

    // Activité Feedback source, dans le cours caché.
    $info = add_moduleinfo((object) [
        'modulename' => 'feedback',
        'module' => $feedbackmodule->id,
        'course' => $course->id,
        'section' => 1,
        'name' => $nom,
        'intro' => $def['intro'],
        'introformat' => FORMAT_HTML,
        'visible' => 1,
        'anonymous' => $def['anonymous'] ? FEEDBACK_ANONYMOUS_YES : FEEDBACK_ANONYMOUS_NO,
        'email_notification' => 0,
        'multiple_submit' => 0,
        'autonumbering' => 1,
        'page_after_submit' => 'Merci pour votre réponse.',
        'page_after_submitformat' => FORMAT_HTML,
        'completionsubmit' => 0,
        'completion' => 0,
    ], $course);
    $feedback = $DB->get_record('feedback', ['id' => $info->instance], '*', MUST_EXIST);

    $position = 0;
    foreach ($def['items'] as $critere) {
        $position++;
        $item = new feedback_item_multichoicerated();
        $presentation = $item->prepare_presentation_values_save($valeurs,
            FEEDBACK_MULTICHOICERATED_VALUE_SEP2, FEEDBACK_MULTICHOICERATED_VALUE_SEP);
        $presentation .= FEEDBACK_MULTICHOICERATED_ADJUST_SEP . '1'; // Choix affichés horizontalement.
        $item->set_data((object) [
            'id' => 0, 'feedback' => $feedback->id, 'template' => 0,
            'name' => $critere, 'label' => 'critere' . $position,
            'presentation' => 'r' . FEEDBACK_MULTICHOICERATED_TYPE_SEP . $presentation,
            'typ' => 'multichoicerated', 'hasvalue' => 1, 'position' => $position,
            'required' => 1, 'dependitem' => 0, 'dependvalue' => '', 'options' => 'h',
            'subtype' => 'r', 'horizontal' => 1, 'hidenoselect' => 1, 'ignoreempty' => 0,
        ]);
        $item->save_item();
    }

    $position++;
    $item = new feedback_item_textarea();
    $item->set_data((object) [
        'id' => 0, 'feedback' => $feedback->id, 'template' => 0,
        'name' => 'Commentaire libre', 'label' => 'commentaire',
        'presentation' => '40|5', 'typ' => 'textarea', 'hasvalue' => 1, 'position' => $position,
        'required' => 0, 'dependitem' => 0, 'dependvalue' => '', 'options' => '',
        'itemwidth' => 40, 'itemheight' => 5,
    ]);
    $item->save_item();

    feedback_save_as_template($feedback, $nom, 1);
    cli_writeln("Modèle public créé : $nom (" . count($def['items']) . " critères notés de 1 à 5 + commentaire)");
}
