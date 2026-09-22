<?php
namespace local_pftmh\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\writer;

/**
 * Données personnelles : une préférence utilisateur (compte déjà ajouté à la cohorte).
 */
class provider implements
        \core_privacy\local\metadata\provider,
        \core_privacy\local\request\user_preference_provider {

    public static function get_metadata(collection $collection): collection {
        $collection->add_user_preference(\local_pftmh\observer::PREFERENCE, 'privacy:metadata:preference');
        return $collection;
    }

    public static function export_user_preferences(int $userid) {
        $valeur = get_user_preferences(\local_pftmh\observer::PREFERENCE, null, $userid);
        if ($valeur !== null) {
            writer::export_user_preference('local_pftmh', \local_pftmh\observer::PREFERENCE, $valeur,
                get_string('privacy:metadata:preference', 'local_pftmh'));
        }
    }
}
