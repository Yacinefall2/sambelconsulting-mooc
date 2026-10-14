<?php
// Lot 4 — Certification et outils de session (décisions du 17/09/2026, voir JOURNAL-INSTALLATION.md).
//
//   P2/P8  champs de cours « Programme PFTMH » (code, durée, compétences) ; logos dans la zone
//          d'images du plugin de certificat ; modèles de site :
//            « PFTMH — Attestation de réussite du module »
//            « PFTMH — Certificat de fin de programme »
//   P3/P4  certificats : envoi automatique aux apprenants et vérification publique par défaut ;
//          vérification de tous les certificats du site sans compte
//   P5     badges : émetteur « Groupe Sambel Consulting — Programme PFTMH »
//   P6     présences : états Présent, En retard, Excusé, Absent (ordre et libellés)
//   P7     BigBlueButton : réglages préparés, module laissé désactivé (serveur au lot 10)
//
// La signature du Directeur général est un emplacement réservé (texte) tant que l'image n'est
// pas fournie. Chaque changement de réglage est tracé dans le journal de configuration.
// Idempotent ; les modèles existants ne sont recréés qu'avec --recreer-modeles.
//
// Usage : docker exec mooc_php php /var/www/scripts/lot4-certification.php [--recreer-modeles]

define('CLI_SCRIPT', true);
require('/var/www/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->libdir . '/gradelib.php');

set_exception_handler(function (Throwable $e) {
    cli_problem(get_class($e) . ' : ' . $e->getMessage() . (empty($e->debuginfo) ? '' : "\n" . $e->debuginfo));
    exit(1);
});

[$options] = cli_get_params(['recreer-modeles' => false]);
\core\session\manager::set_user(get_admin());
$syscontext = context_system::instance();

function reglage(?string $plugin, string $name, $value): void {
    $current = get_config($plugin ?? 'core', $name);
    if ((string) $current === (string) $value) {
        cli_writeln("  = " . ($plugin ?? 'core') . "/$name");
        return;
    }
    set_config($name, $value, $plugin);
    add_to_config_log($name, $current === false ? null : $current, $value, $plugin);
    cli_writeln("  → " . ($plugin ?? 'core') . "/$name : '" . ($current === false ? '' : $current) . "' -> '$value'");
}

// ---------------------------------------------------------------------------------------------
cli_writeln('P3/P4 — Certificats : délivrance et vérification');
reglage('customcert', 'emailstudents', 1);
reglage('customcert', 'verifyany', 1);
reglage('customcert', 'verifyallcertificates', 1);
// Délivrance automatique sans limite de durée : le programme est capitalisable et sans date de fin.
// Avec la valeur par défaut (un an), un module dont la dernière attestation date de plus d'un an
// sortait du traitement automatique (audit du 13/10/2026).
reglage('customcert', 'certificateexecutionperiod', 0);

// ---------------------------------------------------------------------------------------------
cli_writeln('P5 — Badges : émetteur');
reglage(null, 'badges_defaultissuername', 'Groupe Sambel Consulting — Programme PFTMH');
reglage(null, 'badges_defaultissuercontact', 'ceo@sambelconsulting.com');
// Lien « Mes badges » dans le menu utilisateur, après « Notes » (décision du 17/09/2026).
$menu = str_replace("\r", '', (string) get_config('core', 'customusermenuitems'));
if (strpos($menu, '/badges/mybadges.php') === false) {
    $lignes = explode("\n", $menu);
    $pos = 0;
    foreach ($lignes as $i => $ligne) {
        if (strpos($ligne, '/grade/report/mygrades.php') !== false) {
            $pos = $i + 1;
        }
    }
    array_splice($lignes, $pos, 0, ['mybadges,badges|/badges/mybadges.php']);
    reglage(null, 'customusermenuitems', implode("\n", $lignes));
} else {
    cli_writeln('  = menu utilisateur : « Mes badges » présent');
}
// Tuteur (rôle teacher) : les badges sont délivrés automatiquement, pas à la main (décision du 18/09/2026).
$teacherid = $DB->get_field('role', 'id', ['shortname' => 'teacher'], MUST_EXIST);
foreach (['moodle/badges:awardbadge', 'moodle/badges:revokebadge'] as $cap) {
    if ($DB->record_exists('role_capabilities', ['roleid' => $teacherid, 'capability' => $cap,
            'contextid' => $syscontext->id, 'permission' => CAP_ALLOW])) {
        unassign_capability($cap, $teacherid, $syscontext->id);
        cli_writeln("  → tuteur : $cap retiré");
    } else {
        cli_writeln("  = tuteur : $cap non accordé");
    }
}

// ---------------------------------------------------------------------------------------------
cli_writeln('P6 — Présences : états par défaut');
// Le plugin affiche les états dans l'ordre de leur identifiant : les 4 états par défaut
// (attendanceid = 0, copiés dans chaque nouvelle activité) reçoivent l'ordre décidé.
// Les points servent aux statistiques d'assiduité ; les activités sont créées sans note.
$etats = [
    ['P', 'Présent', 2],
    ['R', 'En retard', 1],
    ['E', 'Excusé', 1],
    ['A', 'Absent', 0],
];
$defaults = array_values($DB->get_records('attendance_statuses', ['attendanceid' => 0, 'deleted' => 0, 'setnumber' => 0], 'id'));
if (count($defaults) !== count($etats)) {
    cli_writeln('  ! ' . count($defaults) . ' états par défaut trouvés (4 attendus) : non modifiés');
} else {
    foreach ($etats as $i => [$acronym, $description, $grade]) {
        $s = $defaults[$i];
        if ($s->acronym === $acronym && $s->description === $description && (float) $s->grade === (float) $grade) {
            cli_writeln("  = " . ($i + 1) . ". $acronym $description");
            continue;
        }
        $DB->update_record('attendance_statuses', (object) ['id' => $s->id, 'acronym' => $acronym,
            'description' => $description, 'grade' => $grade]);
        cli_writeln("  → " . ($i + 1) . ". {$s->acronym} {$s->description} -> $acronym $description");
    }
}

// ---------------------------------------------------------------------------------------------
cli_writeln('P7 — BigBlueButton (préparation, module désactivé)');
reglage(null, 'bigbluebuttonbn_recording_default', 1);
reglage(null, 'bigbluebuttonbn_waitformoderator_default', 1);
reglage(null, 'bigbluebuttonbn_welcome_default',
    'Bienvenue dans la classe virtuelle du Programme de Formation des Techniciens de Maintenance Hospitalière (PFTMH). '
    . 'La séance commence à l\'arrivée du formateur. Utilisez la discussion pour poser vos questions.');
if ($DB->get_field('modules', 'visible', ['name' => 'bigbluebuttonbn'])) {
    cli_writeln('  ! bigbluebuttonbn est activé : il doit rester désactivé jusqu\'au lot 10');
} else {
    cli_writeln('  = module bigbluebuttonbn désactivé');
}

// ---------------------------------------------------------------------------------------------
cli_writeln('P2 — Champs de cours « Programme PFTMH »');
$handler = \core_course\customfield\course_handler::create();
$categoryid = null;
foreach ($handler->get_categories_with_fields() as $cat) {
    if ($cat->get('name') === 'Programme PFTMH') {
        $categoryid = $cat->get('id');
    }
}
if (!$categoryid) {
    $categoryid = $handler->create_category('Programme PFTMH');
    cli_writeln('  → catégorie de champs créée');
}
$category = \core_customfield\category_controller::create($categoryid);
$champs = [
    'pftmh_code' => ['text', 'Code du module', 'Code du catalogue PFTMH (ex. PFTMH-M01).'],
    'pftmh_duree' => ['text', 'Durée du module', 'Durée indiquée par la fiche du catalogue (ex. 20 h).'],
    'pftmh_competences' => ['textarea', 'Compétences validées', 'Compétences acquises listées par la fiche du catalogue ; affichées sur l\'attestation.'],
];
$fieldids = [];
foreach ($champs as $shortname => [$type, $name, $description]) {
    $existing = $DB->get_record('customfield_field', ['shortname' => $shortname, 'categoryid' => $categoryid]);
    if ($existing) {
        $fieldids[$shortname] = $existing->id;
        cli_writeln("  = $shortname");
        continue;
    }
    $configdata = ['required' => 0, 'uniquevalues' => 0, 'locked' => 1,
        'visibility' => \core_course\customfield\course_handler::VISIBLETOALL];
    if ($type === 'text') {
        $configdata += ['defaultvalue' => '', 'displaysize' => 50, 'maxlength' => 1333, 'ispassword' => 0, 'link' => '', 'linktarget' => ''];
    } else {
        $configdata += ['defaultvalue' => '', 'defaultvalueformat' => FORMAT_HTML];
    }
    $field = \core_customfield\field_controller::create(0, (object) ['type' => $type, 'categoryid' => $categoryid], $category);
    $handler->save_field_configuration($field, (object) [
        'name' => $name, 'shortname' => $shortname, 'description' => $description,
        'descriptionformat' => FORMAT_HTML, 'configdata' => $configdata,
    ]);
    $fieldids[$shortname] = $field->get('id');
    cli_writeln("  → $shortname ($type) créé");
}

// ---------------------------------------------------------------------------------------------
cli_writeln('P2 — Logos et fonds dans la zone d\'images des certificats');
$fs = get_file_storage();
$logos = [];
$sources = [
    'enabel-detoure.png' => 'logos/enabel-detoure.png',
    'sambel-consulting.png' => 'logos/sambel-consulting.png',
    // Fonds générés par assets/sources/generer.sh (cadre doré, filigrane, sceau du badge).
    'fond-attestation.png' => 'certificats/fond-attestation.png',
    'fond-certificat.png' => 'certificats/fond-certificat.png',
];
foreach ($sources as $filename => $source) {
    $chemin = '/var/www/assets/' . $source;
    $file = $fs->get_file($syscontext->id, 'mod_customcert', 'image', 0, '/', $filename);
    if ($file && $file->get_contenthash() !== sha1_file($chemin)) {
        $file->delete();  // Fichier régénéré depuis : on le remplace.
        $file = null;
    }
    if (!$file) {
        $file = $fs->create_file_from_pathname([
            'contextid' => $syscontext->id, 'component' => 'mod_customcert', 'filearea' => 'image',
            'itemid' => 0, 'filepath' => '/', 'filename' => $filename,
        ], $chemin);
        cli_writeln("  → $filename ajouté");
    } else {
        cli_writeln("  = $filename");
    }
    $logos[$filename] = $file;
}
if ($ancien = $fs->get_file($syscontext->id, 'mod_customcert', 'image', 0, '/', 'enabel.jpg')) {
    $ancien->delete();  // Remplacé par la version détourée (fond transparent).
}

// ---------------------------------------------------------------------------------------------
cli_writeln('P2/P8 — Modèles de certificats (A4 paysage)');

// Charte Sambel (25/09/2026) : vert #0E6A3A ; pour le texte, le bleu de la charte est remplacé
// par sa version assombrie #0978A6, lisible à l'impression comme à l'écran.
$vert = '#0E6A3A';
$bleu = '#0978A6';
$gris = '#2A2F30';

$image = fn(stored_file $f, int $x, int $y, int $w) => ['image', json_encode([
    'width' => $w, 'height' => 0, 'contextid' => $f->get_contextid(), 'filearea' => $f->get_filearea(),
    'itemid' => $f->get_itemid(), 'filepath' => $f->get_filepath(), 'filename' => $f->get_filename(),
]), 'freesans', 10, $gris, $x, $y, $w, 0, 'L'];
$texte = fn(string $t, int $y, int $size, string $font = 'freesans', string $colour = '#3A3A3A', int $x = 148, int $w = 250, int $ref = 1, string $align = 'C')
    => ['text', $t, $font, $size, $colour, $x, $y, $w, $ref, $align];
$fond = fn(stored_file $f) => ['bgimage', json_encode([
    'width' => 0, 'height' => 0, 'contextid' => $f->get_contextid(), 'filearea' => $f->get_filearea(),
    'itemid' => $f->get_itemid(), 'filepath' => $f->get_filepath(), 'filename' => $f->get_filename(),
]), 'freesans', 10, $gris, 0, 0, 0, 0, 'L'];
// Pied : vérification à gauche, sceau du fond au centre (x 131–166 mm), signature à droite.
$pied = fn(string $delivre) => [
    ['qrcode', json_encode(['width' => 26, 'height' => 26]), 'freesans', 10, $gris, 38, 158, 26, 0, 'L'],
    $texte($delivre, 162, 10, 'freesans', $gris, 68, 22, 0, 'L'),
    ['date', json_encode(['dateitem' => '-1', 'dateformat' => 'strftimedate']), 'freesansb', 10, $gris, 88, 162, 40, 0, 'L'],
    $texte('Code de vérification :', 169, 9, 'freesans', $gris, 68, 36, 0, 'L'),
    ['code', '', 'freesansb', 9, $gris, 101, 169, 28, 0, 'L'],
    $texte('Scannez le QR code pour vérifier ce document.', 176, 8, 'freesans', $gris, 68, 60, 0, 'L'),
    $texte('(emplacement de la signature)', 160, 9, 'freesans', '#9A9A9A', 225, 80),
    $texte('Mohamed Sambel Cissé', 173, 11, 'freesansb', $gris, 225, 80),
    $texte('Directeur général, Groupe Sambel Consulting', 179, 9, 'freesans', $gris, 225, 80),
];
// Certificat de fin de programme : trois signatures (demande du 13/10/2026) — Enabel à gauche,
// sous son logo ; le ministère au centre ; M. Cissé à droite, sous le logo Sambel. Le pied garde
// la vérification à gauche et le sceau au centre ; les signatures occupent une rangée au-dessus.
// Les noms des signataires d'Enabel et du ministère ne sont pas encore connus : seule leur fonction
// est imprimée (décision du 14/10/2026).
// Espace de signature agrandi (demande du 13/10/2026) : environ 24 mm de haut au-dessus d'une
// ligne de signature, obtenus en remontant le texte central et en descendant le QR code de 5 mm.
// Le bas de la rangée reste au-dessus du sceau du fond (vers 159 mm), qui fixe la limite.
$signature = fn(int $x, string $qui, string $fonction) => [
    $texte('(emplacement de la signature)', 129, 8, 'freesans', '#BBBBBB', $x, 74),
    $texte('______________________________', 140, 9, 'freesans', '#9A9A9A', $x, 74),
    $texte($qui, 147, 10, 'freesansb', $gris, $x, 74),
    $texte($fonction, 152, 8, 'freesans', $gris, $x, 74),
];
$descendre = fn(array $elements, int $dy) => array_map(function ($e) use ($dy) {
    $e[6] += $dy;          // position verticale
    return $e;
}, $elements);
// Pied du certificat (demandes du 13/10/2026) : le sceau reste au centre (x 131–166 mm, dans
// l'image de fond) ; le texte de vérification (date, code, consigne) est poussé à gauche, aligné
// sur le logo Enabel ; le QR code est poussé à droite, jusqu'au bord intérieur du cadre. Les
// ornements des coins (x < 36 mm et x > 261 mm, à partir de 180 mm de haut) fixent les limites.
$verificationcentree = [
    $texte('Délivré le', 167, 10, 'freesans', $gris, 38, 20, 0, 'L'),
    ['date', json_encode(['dateitem' => '-1', 'dateformat' => 'strftimedate']), 'freesansb', 10, $gris, 58, 167, 40, 0, 'L'],
    $texte('Code de vérification :', 174, 9, 'freesans', $gris, 38, 34, 0, 'L'),
    ['code', '', 'freesansb', 9, $gris, 71, 174, 28, 0, 'L'],
    $texte('Scannez le QR code pour vérifier ce document.', 181, 8, 'freesans', $gris, 38, 62, 0, 'L'),
    ['qrcode', json_encode(['width' => 26, 'height' => 26]), 'freesans', 10, $gris, 234, 163, 26, 0, 'L'],
];
$piedcertificat = array_merge(
    $verificationcentree,
    // Fonction seule, sans nom, en attendant la réponse de Sambel (décision du 14/10/2026, Q19).
    $signature(72, 'Le Représentant résident', 'Enabel au Niger'),
    $signature(148, 'Le Ministre de la Santé Publique', 'et de l\'Hygiène Publique'),
    $signature(224, 'Mohamed Sambel Cissé', 'Directeur général, Groupe Sambel Consulting'),
);
$entete = fn(string $nomfond) => [
    $fond($logos[$nomfond]),
    $image($logos['enabel-detoure.png'], 34, 22, 44),
    $image($logos['sambel-consulting.png'], 219, 20, 44),
    $texte('République du Niger — Ministère de la Santé Publique et de l\'Hygiène Publique (MS/HP)', 42, 11),
    $texte('Programme de Formation des Techniciens de Maintenance Hospitalière (PFTMH)', 49, 12, 'freesansb'),
];

$modeles = [
    'PFTMH — Attestation de réussite du module' => array_merge($entete('fond-attestation.png'), [
        $texte('ATTESTATION DE RÉUSSITE', 62, 28, 'freesansb', $vert),
        $texte('décernée à', 81, 12),
        ['studentname', '', 'freesansb', 22, $gris, 148, 88, 250, 1, 'C'],
        $texte('pour la validation du module', 104, 12),
        ['coursename', '2', 'freesansb', 16, $bleu, 148, 112, 250, 1, 'C'],
        $texte('Durée :', 124, 11, 'freesans', $gris, 146, 40, 2, 'R'),
        ['coursefield', (string) $fieldids['pftmh_duree'], 'freesans', 11, $gris, 150, 124, 60, 0, 'L'],
        $texte('Note obtenue :', 131, 11, 'freesans', $gris, 146, 40, 2, 'R'),
        ['grade', json_encode(['gradeitem' => '0', 'gradeformat' => GRADE_DISPLAY_TYPE_REAL]), 'freesansb', 11, $gris, 150, 131, 16, 0, 'L'],
        $texte('/ 20', 131, 11, 'freesans', $gris, 166, 20, 0, 'L'),
        $texte('Compétences validées', 141, 10, 'freesansb'),
        ['coursefield', (string) $fieldids['pftmh_competences'], 'freesans', 9, $gris, 148, 147, 230, 1, 'C'],
    ], $pied('Délivrée le')),
    'PFTMH — Certificat de fin de programme' => array_merge($entete('fond-certificat.png'), [
        $texte('CERTIFICAT DE FIN DE PROGRAMME', 61, 26, 'freesansb', $vert),
        $texte('décerné à', 78, 12),
        ['studentname', '', 'freesansb', 22, $gris, 148, 84, 250, 1, 'C'],
        $texte('pour avoir validé l\'ensemble des 27 modules du', 97, 12),
        $texte('Programme de Formation des Techniciens de Maintenance Hospitalière', 104, 16, 'freesansb', $bleu),
        $texte('Formation reconnue par le Ministère de la Santé Publique et de l\'Hygiène Publique du Niger', 113, 11),
    ], $piedcertificat),
];

foreach ($modeles as $nom => $elements) {
    $existing = $DB->get_record('customcert_templates', ['name' => $nom, 'contextid' => $syscontext->id]);
    if ($existing && !$options['recreer-modeles']) {
        cli_writeln("  = $nom (existe ; --recreer-modeles pour le reconstruire)");
        continue;
    }
    if ($existing) {
        (new \mod_customcert\template($existing))->delete();
    }
    $template = \mod_customcert\template::create($nom, $syscontext->id);
    $pageid = $template->add_page(false);
    $DB->update_record('customcert_pages', (object) ['id' => $pageid, 'width' => 297, 'height' => 210,
        'leftmargin' => 0, 'rightmargin' => 0, 'timemodified' => time()]);
    $sequence = 0;
    foreach ($elements as [$element, $data, $font, $size, $colour, $x, $y, $w, $ref, $align]) {
        $sequence++;
        $DB->insert_record('customcert_elements', (object) [
            'pageid' => $pageid, 'name' => $element . ' ' . $sequence, 'element' => $element, 'data' => $data,
            'font' => $font, 'fontsize' => $size, 'colour' => $colour, 'posx' => $x, 'posy' => $y,
            'width' => $w, 'refpoint' => $ref, 'alignment' => $align, 'sequence' => $sequence,
            'timecreated' => time(), 'timemodified' => time(),
        ]);
    }
    cli_writeln("  → $nom : " . count($elements) . ' éléments');
}

purge_all_caches();
cli_writeln('Terminé.');
