<?php
// Lot 5 — Création de compte et création de cours (décisions du 21/09/2026).
//
//   I1-I3  catégorie professionnelle demandée et obligatoire à la création de compte (détail ci-dessous)
//   I4     demandes de création de cours désactivées
//
// Catégorie professionnelle :
//
//   I1  le champ de profil « Catégorie professionnelle » (lot 2, publics du catalogue) est demandé
//       dans le formulaire de création de compte et devient obligatoire ; la liste reste celle
//       du catalogue (aucune option « personnel » proposée aux nouveaux inscrits)
//   I2  Moodle impose un champ obligatoire à tous les comptes : les comptes existants sans
//       catégorie (admin, personnel, comptes de test) reçoivent « Techniciens polyvalents de
//       maintenance (TPM) », modifiable dans leur profil, pour ne pas être bloqués à la connexion.
//       En production, seul le compte admin est concerné ; les apprenants choisissent leur
//       catégorie dans le formulaire d'inscription, le personnel la reçoit à sa création par
//       l'administrateur.
//
// Idempotent. Usage : docker exec mooc_php php /var/www/scripts/lot5-inscription.php

define('CLI_SCRIPT', true);
require('/var/www/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');

$defaut = 'Techniciens polyvalents de maintenance (TPM)';
$field = $DB->get_record('user_info_field', ['shortname' => 'categorieprofessionnelle'], '*', MUST_EXIST);
if (!in_array($defaut, explode("\n", str_replace("\r", '', $field->param1)), true)) {
    cli_error("« $defaut » ne figure pas dans la liste du champ : lancer d'abord lot2-champ-categorie-professionnelle.php.");
}

cli_writeln('I2 — Comptes existants sans catégorie');
$sql = "SELECT u.id, u.username
          FROM {user} u
     LEFT JOIN {user_info_data} d ON d.userid = u.id AND d.fieldid = :fieldid
         WHERE u.deleted = 0 AND u.id <> :guestid AND (d.id IS NULL OR d.data = '')";
$comptes = $DB->get_records_sql($sql, ['fieldid' => $field->id, 'guestid' => $CFG->siteguest]);
foreach ($comptes as $compte) {
    if ($id = $DB->get_field('user_info_data', 'id', ['userid' => $compte->id, 'fieldid' => $field->id])) {
        $DB->set_field('user_info_data', 'data', $defaut, ['id' => $id]);
    } else {
        $DB->insert_record('user_info_data', (object) ['userid' => $compte->id, 'fieldid' => $field->id,
            'data' => $defaut, 'dataformat' => 0]);
    }
}
cli_writeln('  ' . (count($comptes) ? '→ ' . count($comptes) . ' compte(s) renseigné(s) : '
    . implode(', ', array_column($comptes, 'username')) : '= aucun compte sans catégorie'));

cli_writeln('I1 — Champ demandé à la création de compte et obligatoire');
if (!$field->signup || !$field->required) {
    $DB->update_record('user_info_field', (object) ['id' => $field->id, 'signup' => 1, 'required' => 1]);
    cli_writeln('  → « Catégorie professionnelle » : affichée à l\'inscription, obligatoire');
} else {
    cli_writeln('  = « Catégorie professionnelle » : affichée à l\'inscription, obligatoire');
}
// Défaut de Moodle 4.5 : sur le formulaire de création de compte, profile_get_signup_fields() appelle
// get_field_config_for_external(), qui retire l'option vide « Choisir... » des listes obligatoires ;
// la première catégorie est alors présélectionnée. Ce script de page remet une option vide en tête
// (le contrôle « requis » de Moodle refuse alors l'envoi tant qu'aucune catégorie n'est choisie).
cli_writeln('I3 — Option « Choisissez votre catégorie… » en tête de liste à l\'inscription');
$marqueur = '<!-- PFTMH : catégorie professionnelle à choisir -->';
$js = $marqueur . <<<'HTML'

<script>
document.addEventListener('DOMContentLoaded', function() {
    if (document.body.id !== 'page-login-signup') {
        return;
    }
    var liste = document.getElementById('id_profile_field_categorieprofessionnelle');
    if (!liste || liste.querySelector('option[value=""]')) {
        return;
    }
    // Formulaire renvoyé après une erreur : Moodle marque le choix déjà fait, on le garde.
    var dejaChoisi = liste.querySelector('option[selected]');
    var vide = document.createElement('option');
    vide.value = '';
    vide.textContent = 'Choisissez votre catégorie…';
    liste.insertBefore(vide, liste.firstChild);
    if (!dejaChoisi) {
        liste.value = '';
    }
});
</script>
HTML;
$footer = (string) get_config('core', 'additionalhtmlfooter');
$debut = strpos($footer, $marqueur);
$nouveau = $debut === false ? trim($footer . "\n" . $js)
    : substr($footer, 0, $debut) . $js . substr($footer, strpos($footer, '</script>', $debut) + strlen('</script>'));
if ($nouveau !== $footer) {
    set_config('additionalhtmlfooter', $nouveau);
    add_to_config_log('additionalhtmlfooter', $footer, $nouveau, 'core');
    cli_writeln('  → script ajouté au pied de page (additionalhtmlfooter)');
} else {
    cli_writeln('  = script présent');
}
// ---------------------------------------------------------------------------------------------
// Demandes de création de cours désactivées : les modules sont créés par script (lot 7) d'après le
// catalogue ; seuls l'administrateur et le gestionnaire créent des cours (décision du 21/09/2026).
cli_writeln('I4 — Demandes de création de cours');
$avant = get_config('core', 'enablecourserequests');
if ((string) $avant !== '0') {
    set_config('enablecourserequests', 0);
    add_to_config_log('enablecourserequests', $avant, 0, 'core');
    cli_writeln("  → enablecourserequests : '$avant' -> '0'");
} else {
    cli_writeln('  = enablecourserequests désactivé');
}
cli_writeln('Terminé.');
