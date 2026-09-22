<?php
// Observateurs d'événements du plugin local PFTMH.

defined('MOODLE_INTERNAL') || die();

$observers = [
    [
        'eventname' => '\core\event\user_loggedin',
        'callback' => '\local_pftmh\observer::user_loggedin',
    ],
];
