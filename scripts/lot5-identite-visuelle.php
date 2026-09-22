<?php
// Lot 5 — Identité visuelle (décisions du 18/09/2026, voir JOURNAL-INSTALLATION.md).
//
//   T1  couleurs provisoires du thème Boost en attendant la charte : bleu Sambel foncé #0B5E8C
//       (couleur principale, contraste WCAG AA sur blanc) et vert Sambel #0F6B3C (accent)
//   T2  logos : logo Sambel dans la barre du haut ; logos Sambel et Enabel côte à côte sur la
//       page de connexion ; icône d'onglet = symbole « S » du logo Sambel
//   A1  page d'accueil publique : logos, présentation du programme (textes du catalogue PFTMH),
//       boutons « Créer un compte » / « Se connecter », emplacement caché pour les témoignages
//
// Images versionnées dans assets/logos/. Chaque changement de réglage est tracé dans le journal
// de configuration. Idempotent : un fichier modifié dans assets/ remplace l'ancien.
//
// Usage : docker exec mooc_php php /var/www/scripts/lot5-identite-visuelle.php

define('CLI_SCRIPT', true);
require('/var/www/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');

set_exception_handler(function (Throwable $e) {
    cli_problem(get_class($e) . ' : ' . $e->getMessage() . (empty($e->debuginfo) ? '' : "\n" . $e->debuginfo));
    exit(1);
});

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
    $court = fn($v) => mb_strlen((string) $v) > 80 ? mb_substr((string) $v, 0, 77) . '…' : (string) $v;
    cli_writeln("  → " . ($plugin ?? 'core') . "/$name : '" . $court($current === false ? '' : $current) . "' -> '" . $court($value) . "'");
}

// ---------------------------------------------------------------------------------------------
cli_writeln('T1 — Couleurs du thème Boost');
reglage('theme_boost', 'brandcolor', '#0B5E8C');
// Vert Sambel pour les éléments « succès » (achèvement, validations), contraste AA sur blanc.
reglage('theme_boost', 'scsspre', '$success: #0F6B3C;');
// Habillage PFTMH (bandeau d'accueil, cartes, page de connexion) : assets/theme/pftmh.scss.
reglage('theme_boost', 'scss', file_get_contents('/var/www/assets/theme/pftmh.scss'));

// ---------------------------------------------------------------------------------------------
cli_writeln('T2 — Logos et icône d\'onglet');
$fs = get_file_storage();
$images = [
    'logo' => 'logos-sambel-enabel.png',      // Page de connexion.
    'logocompact' => 'sambel-consulting.png', // Barre du haut.
    'favicon' => 'favicon-sambel.png',        // Onglet du navigateur.
];
foreach ($images as $setting => $filename) {
    $chemin = '/var/www/assets/logos/' . $filename;
    $existant = $fs->get_area_files($syscontext->id, 'core_admin', $setting, 0, 'id', false);
    $fichier = reset($existant);
    if ($fichier && $fichier->get_filename() === $filename && $fichier->get_contenthash() === sha1_file($chemin)) {
        cli_writeln("  = core_admin/$setting ($filename)");
        continue;
    }
    $fs->delete_area_files($syscontext->id, 'core_admin', $setting, 0);
    $fs->create_file_from_pathname([
        'contextid' => $syscontext->id, 'component' => 'core_admin', 'filearea' => $setting,
        'itemid' => 0, 'filepath' => '/', 'filename' => $filename,
    ], $chemin);
    $current = get_config('core_admin', $setting);
    set_config($setting, '/' . $filename, 'core_admin');
    add_to_config_log($setting, $current === false ? null : $current, '/' . $filename, 'core_admin');
    cli_writeln("  → core_admin/$setting : $filename");
}

// Page de connexion (modèle : page de connexion de l'UNCHK, décision du 21/09/2026) : photo en plein
// écran, formulaire dans une carte en verre dépoli (pftmh.scss). Photo libre de droits provisoire,
// voir assets/theme/SOURCES.md.
// Moodle réencode les JPEG à l'enregistrement : on compare à l'empreinte du fichier source mémorisée.
$chemin = '/var/www/assets/theme/fond-connexion.jpg';
$existant = $fs->get_area_files($syscontext->id, 'theme_boost', 'loginbackgroundimage', 0, 'id', false);
if (!$existant || get_config('pftmh', 'fond_connexion_sha1') !== sha1_file($chemin)) {
    set_config('fond_connexion_sha1', sha1_file($chemin), 'pftmh');
    $fs->delete_area_files($syscontext->id, 'theme_boost', 'loginbackgroundimage', 0);
    $fs->create_file_from_pathname([
        'contextid' => $syscontext->id, 'component' => 'theme_boost', 'filearea' => 'loginbackgroundimage',
        'itemid' => 0, 'filepath' => '/', 'filename' => 'fond-connexion.jpg',
    ], $chemin);
    set_config('loginbackgroundimage', '/fond-connexion.jpg', 'theme_boost');
    add_to_config_log('loginbackgroundimage', null, '/fond-connexion.jpg', 'theme_boost');
    cli_writeln('  → theme_boost/loginbackgroundimage : fond-connexion.jpg');
} else {
    cli_writeln('  = theme_boost/loginbackgroundimage');
}
// Pas de bouton « Accéder en tant qu'anonyme » : aucun cours n'est ouvert aux visiteurs anonymes
// (décision du 21/09/2026 ; la page d'accueil publique reste visible sans compte).
reglage(null, 'guestloginbutton', 0);
// Œil pour afficher le mot de passe sur tous les écrans (par défaut : petits écrans seulement).
reglage(null, 'loginpasswordtoggle', TOGGLE_SENSITIVE_ENABLED);
// Titre visible de la carte : « Connexion » au lieu de « Connexion à <nom du site> »
// (personnalisation de la langue fr, pack fr_local).
require_once($CFG->dirroot . '/admin/tool/customlang/locallib.php');
$componentid = $DB->get_field('tool_customlang_components', 'id', ['name' => 'core']);
if (!$componentid) {
    tool_customlang_utils::checkout('fr');
    $componentid = $DB->get_field('tool_customlang_components', 'id', ['name' => 'core'], MUST_EXIST);
}
$record = $DB->get_record('tool_customlang', ['lang' => 'fr', 'componentid' => $componentid, 'stringid' => 'loginto'],
    '*', MUST_EXIST);
if ($record->local !== 'Connexion') {
    $DB->update_record('tool_customlang', (object) ['id' => $record->id, 'local' => 'Connexion', 'modified' => 1,
        'timecustomized' => time()]);
    tool_customlang_utils::checkin('fr');
    cli_writeln('  → chaîne core/loginto (fr) : « Connexion »');
} else {
    cli_writeln('  = chaîne core/loginto (fr)');
}

// ---------------------------------------------------------------------------------------------
cli_writeln('A1 — Page d\'accueil publique (présentation du programme, d\'après le catalogue PFTMH)');
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/course/modlib.php');
$site = get_site();
course_create_sections_if_missing($site, [0, 1]);
$section = $DB->get_record('course_sections', ['course' => $site->id, 'section' => 1], '*', MUST_EXIST);
$sectioncontext = context_course::instance($site->id);

// Logos Sambel et Enabel dans la zone de fichiers de la section.
$chemin = '/var/www/assets/logos/logos-sambel-enabel.png';
$fichier = $fs->get_file($sectioncontext->id, 'course', 'section', $section->id, '/', 'logos-sambel-enabel.png');
if (!$fichier || $fichier->get_contenthash() !== sha1_file($chemin)) {
    $fs->delete_area_files($sectioncontext->id, 'course', 'section', $section->id);
    $fs->create_file_from_pathname([
        'contextid' => $sectioncontext->id, 'component' => 'course', 'filearea' => 'section',
        'itemid' => $section->id, 'filepath' => '/', 'filename' => 'logos-sambel-enabel.png',
    ], $chemin);
    cli_writeln('  → logos de la page d\'accueil');
}

$presentation = <<<'HTML'
<div class="pftmh-accueil">
<div class="pftmh-hero">
<div class="pftmh-logos"><img src="@@PLUGINFILE@@/logos-sambel-enabel.png" alt="Logos du Groupe Sambel Consulting et d'Enabel" width="435" height="90"></div>
<div><span class="pftmh-sigle">PFTMH</span></div>
<h2>Programme de Formation des Techniciens de Maintenance Hospitalière</h2>
<p>République du Niger — Ministère de la Santé Publique et de l'Hygiène Publique (MS/HP)</p>
<p>avec l'appui d'Enabel, Agence belge de développement (projet PASS SUTURA), mis en œuvre par le Groupe Sambel Consulting</p>
<div class="pftmh-actions"><a class="btn btn-light btn-lg" href="/login/signup.php">Créer un compte</a><a class="btn btn-outline-light btn-lg" href="/login/index.php">Se connecter</a></div>
</div>
<div class="pftmh-chiffres">
<div class="pftmh-chiffre"><strong>27</strong><span>modules</span></div>
<div class="pftmh-chiffre"><strong>3</strong><span>blocs thématiques</span></div>
<div class="pftmh-chiffre"><strong>≈ 500 h</strong><span>de formation sur 6 mois</span></div>
<div class="pftmh-chiffre"><strong>60 %</strong><span>de pratique à l'atelier de Dosso</span></div>
</div>
<div class="pftmh-objectif">
<h3>Objectif</h3>
<p>Former des techniciens de maintenance hospitalière capables d'assurer l'installation, la maintenance préventive et curative, et la gestion des équipements biomédicaux dans les formations sanitaires du Niger.</p>
</div>
<div class="pftmh-cartes">
<div class="pftmh-carte">
<h3><span class="pftmh-icone"><i class="fa fa-users" aria-hidden="true"></i></span>Public visé</h3>
<ul>
<li>Techniciens de maintenance hospitalière</li>
<li>Techniciens supérieurs biomédicaux</li>
<li>Ingénieurs biomédicaux</li>
<li>Électrotechniciens hospitaliers</li>
<li>Électromécaniciens en milieu de santé</li>
<li>Techniciens polyvalents de maintenance</li>
</ul>
</div>
<div class="pftmh-carte">
<h3><span class="pftmh-icone"><i class="fa fa-book" aria-hidden="true"></i></span>Le programme</h3>
<ul>
<li><strong>Bloc 1 — Sécurité et fondamentaux</strong> : 12 modules</li>
<li><strong>Bloc 2 — Techniques électriques</strong> : 8 modules</li>
<li><strong>Bloc 3 — Spécialités biomédicales</strong> : 7 modules</li>
<li>Formation modulaire et capitalisable : 40 % de théorie en ligne, 60 % de pratique</li>
<li>Sessions de 20 participants ; formation en français</li>
</ul>
</div>
<div class="pftmh-carte">
<h3><span class="pftmh-icone"><i class="fa fa-certificate" aria-hidden="true"></i></span>Certification</h3>
<ul>
<li><strong>Attestation de réussite</strong> pour chaque module validé (note d'au moins 12/20), avec un badge numérique</li>
<li><strong>Certificat de fin de programme</strong> après validation des 27 modules</li>
<li>Formation reconnue par le Ministère de la Santé Publique et de l'Hygiène Publique du Niger</li>
<li>Documents vérifiables en ligne par QR code</li>
</ul>
</div>
</div>
</div>
HTML;
$summary = str_replace('href="/', 'href="' . $CFG->wwwroot . '/', $presentation);
if ($section->summary !== $summary || (string) $section->summaryformat !== (string) FORMAT_HTML) {
    $DB->update_record('course_sections', (object) ['id' => $section->id, 'name' => '', 'summary' => $summary,
        'summaryformat' => FORMAT_HTML, 'timemodified' => time()]);
    cli_writeln('  → section de présentation mise à jour');
} else {
    cli_writeln('  = section de présentation');
}

// Emplacement réservé aux témoignages : caché tant qu'ils ne sont pas fournis.
// (Moodle dérive le nom d'une zone de texte de son contenu : on la retrouve par son texte.)
$nomtemoignages = 'Témoignages (emplacement réservé)';
$existe = $DB->record_exists_select('label', 'course = ? AND ' . $DB->sql_like('intro', '?'),
    [$site->id, '%Emplacement réservé : témoignages%']);
if (!$existe) {
    add_moduleinfo((object) [
        'modulename' => 'label', 'module' => $DB->get_field('modules', 'id', ['name' => 'label']),
        'course' => $site->id, 'section' => 1, 'visible' => 0, 'name' => $nomtemoignages,
        'introeditor' => ['text' => '<h3>Témoignages</h3><p><em>Emplacement réservé : témoignages d\'apprenants '
            . 'et de formateurs à fournir. Rendre visible une fois le contenu ajouté.</em></p>',
            'format' => FORMAT_HTML, 'itemid' => 0],
    ], $site);
    cli_writeln('  → emplacement « Témoignages » créé (caché)');
} else {
    cli_writeln('  = emplacement « Témoignages »');
}

// Sous la présentation : les cours rangés par catégorie (un bloc = une catégorie, 27 modules),
// plutôt qu'une longue liste à plat ; une fois connecté, « Mes cours » d'abord.
reglage(null, 'frontpage', (string) FRONTPAGECATEGORYCOMBO);
reglage(null, 'frontpageloggedin', FRONTPAGEENROLLEDCOURSELIST . ',' . FRONTPAGECATEGORYCOMBO);

// Cours gabarit ADDIE : caché aux apprenants et aux visiteurs, visible des formateurs et
// administrateurs qui s'en servent de modèle (décision du 18/09/2026).
$gabarit = $DB->get_record('course', ['shortname' => 'GABARIT-ADDIE-01']);
if ($gabarit && $gabarit->visible) {
    course_change_visibility($gabarit->id, false);
    cli_writeln('  → cours GABARIT-ADDIE-01 caché');
} else if ($gabarit) {
    cli_writeln('  = cours GABARIT-ADDIE-01 caché');
}

// Résumé du site : description courte (moteurs de recherche, blocs de présentation).
$resume = '<p>Plateforme de formation en ligne du Programme de Formation des Techniciens de Maintenance '
    . 'Hospitalière (PFTMH) du Niger : 27 modules, attestations et certificat vérifiables.</p>';
if ($site->summary !== $resume) {
    $DB->update_record('course', (object) ['id' => $site->id, 'summary' => $resume, 'summaryformat' => FORMAT_HTML]);
    cli_writeln('  → résumé du site mis à jour');
}
rebuild_course_cache($site->id, true);

// ---------------------------------------------------------------------------------------------
cli_writeln('L1 — Langues de l\'interface : français, haoussa et anglais');
$langues = get_string_manager()->get_list_of_translations(true);
if (!isset($langues['ha'])) {
    (new \tool_langimport\controller())->install_languagepacks('ha');
    get_string_manager()->reset_caches();
    cli_writeln('  → pack de langue ha (Hausa) installé');
} else {
    cli_writeln('  = pack de langue ha installé');
}
// Le pack haoussa ne traduit qu'une faible part de l'interface : le reste s'affiche en français
// (langue parente) plutôt qu'en anglais. Moodle ne lit la langue parente que dans le langconfig.php
// du pack lui-même : une mise à jour du pack ha l'écrase, relancer alors ce script.
$langconfig = $CFG->dataroot . '/lang/ha/langconfig.php';
$contenu = file_get_contents($langconfig);
if (strpos($contenu, "\$string['parentlanguage'] = 'fr';") === false) {
    $contenu = preg_replace("/^\\\$string\\['parentlanguage'\\].*\\n/m", '', $contenu);
    file_put_contents($langconfig, rtrim($contenu) . "\n\$string['parentlanguage'] = 'fr';\n");
    get_string_manager()->reset_caches();
    cli_writeln('  → haoussa : langue parente = français');
} else {
    cli_writeln('  = haoussa : langue parente = français');
}
// Menu des langues : français, haoussa et anglais (anglais ajouté le 21/09/2026 à la demande de
// l'utilisatrice ; pack complet, langue de base de Moodle).
reglage(null, 'langlist', 'fr,ha,en');
// Toujours français à l'arrivée, quelle que soit la langue du navigateur (langue du programme ;
// les messages personnalisés n'existent qu'en français) ; chacun change de langue par le menu.
reglage(null, 'autolang', 0);
reglage(null, 'langmenu', 1);

theme_reset_all_caches();
purge_all_caches();
cli_writeln('Terminé.');
