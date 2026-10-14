<?php
// Lot 2 — Création des comptes : par l'équipe, à partir de la liste des admis.
//
// Décision du 14/10/2026 : on suit le catalogue (p. 11, « Conditions d'admission ») — diplôme ou
// validation des acquis, accord du directeur de l'établissement, sélection par le comité du
// ministère de la Formation professionnelle et technique. Seuls les candidats retenus entrent :
// le formulaire public de création de compte est FERMÉ, et l'administrateur importe la liste des
// admis (Administration › Utilisateurs › Importer des utilisateurs, fichier CSV). Les
// caractéristiques MOOC admettent les deux voies (« inscription manuelle, auto-inscription ou
// import CSV par lot »).
//
// Avant cette décision (21/09/2026), ce script ouvrait l'auto-inscription par courriel
// (registerauth = email) ; --ouvrir rétablit cet état.
//
// Idempotent. Usage : docker exec mooc_php php /var/www/scripts/lot2-auto-inscription.php [--ouvrir]

define('CLI_SCRIPT', true);
require('/var/www/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->libdir . '/authlib.php');

[$options] = cli_get_params(['ouvrir' => false]);
$voulu = $options['ouvrir'] ? 'email' : '';
$etat = $voulu ? 'création de compte en ligne ouverte' : 'création de compte en ligne fermée';

if ($voulu === 'email' && !is_enabled_auth('email')) {
    cli_error("Le plugin d'authentification « email » doit être activé (Administration › Plugins › Authentification).");
}

$old = (string) get_config('core', 'registerauth');
if ($old === $voulu) {
    cli_writeln("= registerauth = « $voulu » ($etat)");
} else {
    set_config('registerauth', $voulu);
    add_to_config_log('registerauth', $old, $voulu, 'core');
    cli_writeln("→ registerauth : « $old » → « $voulu » ($etat)");
}

// Consigne affichée sur la page de connexion.
$consigne = $voulu
    ? ''
    : 'L\'accès à la plateforme est réservé aux candidats retenus par le comité de sélection du '
      . 'programme PFTMH. Vos identifiants vous sont envoyés par e-mail lors de votre inscription '
      . 'par l\'équipe du programme. Identifiants perdus : utilisez « Mot de passe perdu ? ».';
if ((string) get_config('core', 'auth_instructions') !== $consigne) {
    set_config('auth_instructions', $consigne);
    cli_writeln('→ consigne de la page de connexion mise à jour');
} else {
    cli_writeln('= consigne de la page de connexion');
}
purge_all_caches();
