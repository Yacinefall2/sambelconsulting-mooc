<?php
// Lot 5 — Identité visuelle (décisions du 18/09/2026, voir JOURNAL-INSTALLATION.md).
//
//   T1  couleurs et police de la charte Sambel (appliquées le 25/09/2026) : bleu #0C9EDA pour les
//       surfaces, sa version assombrie #0978A6 pour les textes et boutons (contraste WCAG AA),
//       vert #0E6A3A, anthracite #121718, police Segoe UI
//   T2  logos : logo Sambel dans la barre du haut ; logos Sambel et Enabel côte à côte sur la
//       page de connexion ; icône d'onglet = symbole « S » du logo Sambel
//   A1  page d'accueil publique : logos, présentation du programme (textes du catalogue PFTMH),
//       bouton « Se connecter » (plus de « Créer un compte » : comptes créés par l'équipe à
//       partir de la liste des admis, décision du 14/10/2026), emplacement caché pour les témoignages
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
cli_writeln('T1 — Couleurs et police de la charte Sambel (mise à jour du 25/09/2026)');
// Charte : bleu #0C9EDA, vert #0E6A3A, anthracite #121718, police Segoe UI.
// Le bleu de la charte ne donne que 3,0:1 sur blanc : la couleur principale (liens, boutons,
// titres) est la même teinte assombrie (#0978A6), conforme WCAG 2.1 AA y compris sur les fonds
// gris pâle de Moodle (4,60:1 au pire).
// Le bleu de la charte lui-même sert aux surfaces et au décor (voir assets/theme/pftmh.scss).
reglage('theme_boost', 'brandcolor', '#0978A6');
reglage('theme_boost', 'scsspre', implode("
", [
    '$success: #0E6A3A;',      // achèvement, validations (6,68:1)
    '$body-color: #121718;',   // texte courant, anthracite de la charte (18,1:1)
    // Police de la charte, avec les solutions de repli Android, iOS et Linux.
    '$font-family-sans-serif: "Segoe UI", system-ui, -apple-system, "Roboto", "Helvetica Neue", Arial, "Noto Sans", sans-serif;',
]));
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

// Images de la page d'accueil : logos et photos de la mosaïque du bandeau (brochure Sambel,
// voir assets/accueil/SOURCES.md). Elles vivent dans la zone de fichiers de la section et sont
// appelées dans le HTML ci-dessous par @@PLUGINFILE@@.
$visuels = [
    '/var/www/assets/logos/logos-sambel-enabel.png',
    '/var/www/assets/accueil/accueil-1-techniciens.jpg',
    '/var/www/assets/accueil/accueil-2-oxygene.jpg',
    '/var/www/assets/accueil/accueil-3-formation.jpg',
    '/var/www/assets/accueil/accueil-4-intervention.jpg',
];
// Moodle réencode les JPEG à l'enregistrement : on compare à l'empreinte du fichier source
// mémorisée, comme pour le fond de la page de connexion.
foreach ($visuels as $chemin) {
    $nom = basename($chemin);
    $cle = 'accueil_' . preg_replace('/[^a-z0-9]+/', '_', strtolower($nom)) . '_sha1';
    $fichier = $fs->get_file($sectioncontext->id, 'course', 'section', $section->id, '/', $nom);
    if ($fichier && get_config('pftmh', $cle) === sha1_file($chemin)) {
        cli_writeln("  = image $nom");
        continue;
    }
    set_config($cle, sha1_file($chemin), 'pftmh');
    if ($fichier) {
        $fichier->delete();
    }
    $fs->create_file_from_pathname([
        'contextid' => $sectioncontext->id, 'component' => 'course', 'filearea' => 'section',
        'itemid' => $section->id, 'filepath' => '/', 'filename' => $nom,
    ], $chemin);
    cli_writeln("  → image $nom");
}

$presentation = <<<'HTML'
<div class="pftmh-accueil">
<div class="pftmh-hero">
<div class="pftmh-grille">
<div class="pftmh-hero-texte">
<div class="pftmh-logos"><img src="@@PLUGINFILE@@/logos-sambel-enabel.png" alt="Logos du Groupe Sambel Consulting et d'Enabel" width="435" height="90"></div>
<div><span class="pftmh-sigle">PFTMH</span></div>
<h2>Formation en maintenance hospitali&egrave;re pour les techniciens du Niger</h2>
<ul class="pftmh-points">
<li>Plus de 27 modules, &agrave; suivre en ligne &agrave; votre rythme</li>
<li>Attestation et badge pour chaque module valid&eacute;</li>
<li>Certificat reconnu par le minist&egrave;re de la sant&eacute; publique</li>
<li>Travaux pratiques en session &agrave; l'atelier de Dosso</li>
<li>Sur ordinateur, tablette et t&eacute;l&eacute;phone ; cours t&eacute;l&eacute;chargeables hors connexion</li>
</ul>
<div class="pftmh-panneau">
<p>Ce que vous apprendrez &agrave; maintenir, module apr&egrave;s module</p>
<p class="pftmh-note">Aucun domaine &agrave; choisir : chaque apprenant suit les 27 modules du programme.</p>
<div class="pftmh-pastilles">
<span>&Eacute;lectricit&eacute; hospitali&egrave;re</span>
<span>Imagerie m&eacute;dicale</span>
<span>Bloc op&eacute;ratoire</span>
<span>Laboratoire m&eacute;dical</span>
<span>Surveillance m&eacute;dicale</span>
<span>Installations solaires</span>
<span>Entretien des gros appareils</span>
<span>GMAO</span>
<span>Sant&eacute; et s&eacute;curit&eacute;</span>
</div>
</div>
<div class="pftmh-actions"><a class="btn btn-light btn-lg" href="/login/index.php">Se connecter</a></div>
<p class="pftmh-note">Acc&egrave;s r&eacute;serv&eacute; aux candidats retenus par le comit&eacute; de s&eacute;lection : vos identifiants vous sont envoy&eacute;s par e-mail.</p>
</div>
<div class="pftmh-mosaique">
<figure><img src="@@PLUGINFILE@@/accueil-1-techniciens.jpg" alt="Deux techniciens en intervention sur un &eacute;quipement biom&eacute;dical"></figure>
<figure><img src="@@PLUGINFILE@@/accueil-2-oxygene.jpg" alt="Technicien devant une centrale de production d'oxyg&egrave;ne"></figure>
<figure><img src="@@PLUGINFILE@@/accueil-3-formation.jpg" alt="Formation pratique sur un &eacute;quipement d'ophtalmologie"></figure>
<figure><img src="@@PLUGINFILE@@/accueil-4-intervention.jpg" alt="Technicien en intervention, cadrage rapproch&eacute;"></figure>
</div>
</div>
</div>
<div class="pftmh-chiffres">
<div class="pftmh-chiffre"><strong>+27</strong><span>modules</span></div>
<div class="pftmh-chiffre"><strong>3</strong><span>blocs th&eacute;matiques</span></div>
<div class="pftmh-chiffre"><strong>&asymp; 500 h</strong><span>cours, pratique et &eacute;valuations</span></div>
<div class="pftmh-chiffre"><strong>12/20</strong><span>pour valider un module</span></div>
</div>
<div class="pftmh-objectif">
<h3>Objectif</h3>
<p>Former des techniciens de maintenance hospitali&egrave;re capables d'assurer l'installation, la maintenance pr&eacute;ventive et curative, et la gestion des &eacute;quipements biom&eacute;dicaux dans les formations sanitaires du Niger.</p>
</div>
<div class="pftmh-cartes" id="pftmh-programme">
<div class="pftmh-carte">
<h3><span class="pftmh-icone"><i class="fa fa-users" aria-hidden="true"></i></span>Public vis&eacute;</h3>
<ul>
<li>Techniciens de maintenance hospitali&egrave;re</li>
<li>Techniciens sup&eacute;rieurs biom&eacute;dicaux</li>
<li>Ing&eacute;nieurs biom&eacute;dicaux</li>
<li>&Eacute;lectrotechniciens hospitaliers</li>
<li>&Eacute;lectrom&eacute;caniciens en milieu de sant&eacute;</li>
<li>Techniciens polyvalents de maintenance</li>
</ul>
</div>
<div class="pftmh-carte">
<h3><span class="pftmh-icone"><i class="fa fa-book" aria-hidden="true"></i></span>Le programme</h3>
<ul>
<li>27 modules r&eacute;partis en 3 blocs</li>
<li><strong>Bloc 1</strong> &mdash; S&eacute;curit&eacute; et fondamentaux</li>
<li><strong>Bloc 2</strong> &mdash; Techniques &eacute;lectriques</li>
<li><strong>Bloc 3</strong> &mdash; Sp&eacute;cialit&eacute;s biom&eacute;dicales</li>
<li>Th&eacute;orie en ligne et travaux pratiques &agrave; l'atelier de Dosso</li>
<li>Sessions de 20 participants ; formation en fran&ccedil;ais</li>
</ul>
</div>
<div class="pftmh-carte">
<h3><span class="pftmh-icone"><i class="fa fa-certificate" aria-hidden="true"></i></span>Certification</h3>
<ul>
<li><strong>Attestation de r&eacute;ussite</strong> pour chaque module valid&eacute; (note d'au moins 12/20), avec un badge num&eacute;rique</li>
<li><strong>Certificat de fin de programme</strong> apr&egrave;s validation des 27 modules</li>
<li>Formation reconnue par le minist&egrave;re de la sant&eacute; publique et de l'hygi&egrave;ne publique du Niger</li>
<li>Documents v&eacute;rifiables en ligne par QR code</li>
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

// Menu de la barre du haut (maquette validée le 25/09/2026) : « Le programme » descend vers les
// cartes de présentation, « Les 27 modules » ouvre la liste des cours rangés par bloc.
// Pas d'entrée « Certification » : la page correspondante n'existe pas ; l'information reste dans
// la carte « Certification » de la page d'accueil.
// Les adresses contiennent l'adresse du site : relancer ce script si elle change.
reglage(null, 'custommenuitems', implode("\n", [
    'Le programme|' . $CFG->wwwroot . '/#pftmh-programme',
    'Les 27 modules|' . $CFG->wwwroot . '/course/index.php',
]));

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
