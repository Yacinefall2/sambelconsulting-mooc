<?php  // Moodle configuration file
// Lot 6 — Configuration externalisée : toutes les valeurs propres à un environnement (adresse du
// site, base de données, e-mail, cache, proxy HTTPS) viennent des variables d'environnement,
// renseignées dans le fichier .env (jamais versionné ; modèle : .env.example). Ce fichier est
// versionné et identique en développement et en production.
//
// Monté sur /var/www/moodle/config.php par docker-compose.yml (développement) et copié dans
// l'image de production.

unset($CFG);
global $CFG;
$CFG = new stdClass();

/** Valeur d'une variable d'environnement, ou valeur par défaut si elle est absente ou vide. */
$env = static function (string $nom, $defaut = null) {
    $valeur = getenv($nom);
    return ($valeur === false || $valeur === '') ? $defaut : $valeur;
};

// ------------------------------------------------------------------ Base de données
$CFG->dbtype    = 'mysqli';
$CFG->dblibrary = 'native';
$CFG->dbhost    = $env('MOODLE_DB_HOST', 'mysql');
$CFG->dbname    = $env('MYSQL_DATABASE', 'moodle');
$CFG->dbuser    = $env('MYSQL_USER', 'moodleuser');
$CFG->dbpass    = $env('MYSQL_PASSWORD', '');
$CFG->prefix    = 'mdl_';
$CFG->dboptions = [
    'dbpersist' => 0,
    'dbport' => '',
    'dbsocket' => '',
    'dbcollation' => 'utf8mb4_unicode_ci',
];

// ------------------------------------------------------------------ Site
$CFG->wwwroot   = rtrim($env('MOODLE_WWWROOT', 'http://localhost:8080'), '/');
$CFG->dataroot  = $env('MOODLE_DATAROOT', '/var/www/moodledata');
$CFG->admin     = 'admin';
// 0777 en développement (conteneurs php et cron n'écrivent pas avec le même utilisateur) ;
// l'image de production fait tourner les deux sous www-data et impose 02770.
$CFG->directorypermissions = octdec($env('MOODLE_DIRPERMS', '0777'));

// Derrière un proxy ou un répartiteur qui termine le HTTPS (sinon laisser vide).
if ($env('MOODLE_SSLPROXY') === '1') {
    $CFG->sslproxy = true;
}

// Fichiers de cours envoyés par Nginx après contrôle des droits par Moodle (X-Accel-Redirect ;
// emplacement /dataroot/ déclaré dans docker/nginx/moodle-commun.conf).
// Activé en production (MOODLE_XSENDFILE=1). Désactivé jusqu'ici en développement parce que, quand
// le projet était sur le disque Windows, Nginx ne voyait pas de façon fiable le dossier moodledata
// (fichiers « introuvables »). Depuis le passage sous WSL (28/09/2026), à tester en local avant la
// mise en ligne.
if ($env('MOODLE_XSENDFILE') === '1') {
    $CFG->xsendfile = 'X-Accel-Redirect';
    $CFG->xsendfilealiases = ['/dataroot/' => $CFG->dataroot];
}

// ------------------------------------------------------------------ E-mail (SMTP)
// Réglages imposés par l'environnement : Mailpit en développement, Amazon SES en production.
// Ils remplacent ceux de l'administration du site, qui s'affichent alors grisés.
if ($smtp = $env('MOODLE_SMTP_HOSTS')) {
    $CFG->smtphosts = $smtp;
    $CFG->smtpsecure = $env('MOODLE_SMTP_SECURE', '');
    $CFG->smtpauthtype = $env('MOODLE_SMTP_AUTHTYPE', 'LOGIN');
    $CFG->smtpuser = $env('MOODLE_SMTP_USER', '');
    $CFG->smtppass = $env('MOODLE_SMTP_PASS', '');
}
if ($noreply = $env('MOODLE_NOREPLY_ADDRESS')) {
    $CFG->noreplyaddress = $noreply;
}

// ------------------------------------------------------------------ Sessions (Redis)
// Sessions des utilisateurs dans Redis plutôt que dans des fichiers : plus rapide et adapté à la
// charge (caches applicatifs : scripts/lot6-cache-redis.php).
if ($redis = $env('MOODLE_REDIS_HOST')) {
    $CFG->session_handler_class = '\core\session\redis';
    $CFG->session_redis_host = $redis;
    $CFG->session_redis_port = (int) $env('MOODLE_REDIS_PORT', 6379);
    $CFG->session_redis_database = 0;
    $CFG->session_redis_prefix = 'pftmh_sess_';
    $CFG->session_redis_acquire_lock_timeout = 120;
    $CFG->session_redis_lock_expire = 7200;
}

// ------------------------------------------------------------------ Environnement
// Production : pas de modification des plugins depuis l'interface, pas de messages de débogage.
if ($env('MOODLE_ENV', 'dev') === 'prod') {
    $CFG->disableupdateautodeploy = true;
    $CFG->preventexecpath = true;
    $CFG->debug = 0;
    $CFG->debugdisplay = 0;
}

require_once(__DIR__ . '/lib/setup.php');
// There is no php closing tag in this file,
// it is intentional because it prevents trailing whitespace problems!
