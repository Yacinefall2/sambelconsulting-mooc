<?php
namespace local_pftmh;

/**
 * Accès automatique aux modules (décision du 21/09/2026) : à sa première connexion, un compte créé
 * par l'inscription en ligne (méthode « email », donc confirmé par l'apprenant) est ajouté à la
 * cohorte « Tous les Apprenants » ; la synchronisation de cohorte de chaque module l'y inscrit.
 *
 * Une seule fois par compte (préférence utilisateur) : un compte retiré de la cohorte par
 * l'administrateur n'y est pas remis. Les comptes créés par l'administrateur (autre méthode
 * d'authentification) ne sont pas concernés.
 */
class observer {
    /** Identifiant de la cohorte de tous les apprenants. */
    const COHORTE = 'tous-apprenants';
    /** Préférence posée une fois l'ajout fait. */
    const PREFERENCE = 'local_pftmh_cohorte_auto';

    public static function user_loggedin(\core\event\user_loggedin $event): void {
        global $CFG, $DB;
        $user = $DB->get_record('user', ['id' => $event->objectid, 'deleted' => 0]);
        if (!$user || $user->auth !== 'email' || !$user->confirmed
                || get_user_preferences(self::PREFERENCE, null, $user->id)) {
            return;
        }
        $cohortid = $DB->get_field('cohort', 'id', ['idnumber' => self::COHORTE]);
        if (!$cohortid) {
            return;
        }
        require_once($CFG->dirroot . '/cohort/lib.php');
        if (!$DB->record_exists('cohort_members', ['cohortid' => $cohortid, 'userid' => $user->id])) {
            cohort_add_member($cohortid, $user->id);
        }
        set_user_preference(self::PREFERENCE, 1, $user->id);
    }
}
