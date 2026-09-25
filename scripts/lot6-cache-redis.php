<?php
// Lot 6 — Caches applicatifs de Moodle dans Redis (performance, plan d'action lot 6).
//
// Les sessions passent par Redis via docker/moodle/config.php (variable MOODLE_REDIS_HOST).
// Ce script ajoute une instance de stockage Redis au cache de Moodle et y dirige les caches
// « application » (chaînes de langue, structure des cours, configuration…). La configuration
// du cache de Moodle vit dans moodledata/muc/config.php, pas dans la base : script à relancer
// après une installation neuve (procédure de déploiement).
//
// Idempotent. Usage : docker exec mooc_php php /var/www/scripts/lot6-cache-redis.php

define('CLI_SCRIPT', true);
require('/var/www/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->dirroot . '/cache/stores/redis/lib.php');

$hote = getenv('MOODLE_REDIS_HOST');
if (!$hote) {
    cli_error('MOODLE_REDIS_HOST absent du fichier .env : cache Redis non configuré.');
}
$serveur = $hote . ':' . (getenv('MOODLE_REDIS_PORT') ?: 6379);
$nom = 'Redis PFTMH';
$configuration = [
    'server' => $serveur,
    'prefix' => 'pftmh_muc_',
    'password' => '',
    'serializer' => Redis::SERIALIZER_PHP,
    'compressor' => cachestore_redis::COMPRESSOR_NONE,
    'connectiontimeout' => 3,
    'encryption' => false,
    'cafile' => '',
    'clustermode' => false,
];

$factory = cache_factory::instance();
$config = $factory->create_config_instance(true);
$writer = cache_config_writer::instance();

cli_writeln('C1 — Instance de stockage Redis');
if (array_key_exists($nom, $config->get_all_stores())) {
    $writer->edit_store_instance($nom, 'redis', $configuration);
    cli_writeln("  = « $nom » ($serveur) mise à jour");
} else {
    $writer->add_store_instance($nom, 'redis', $configuration);
    cli_writeln("  → « $nom » ajoutée ($serveur)");
}

cli_writeln('C2 — Caches « application » dirigés vers Redis');
$writer->set_mode_mappings([
    cache_store::MODE_APPLICATION => [$nom, 'default_application'],
    cache_store::MODE_SESSION => ['default_session'],
    cache_store::MODE_REQUEST => ['default_request'],
]);
cli_writeln("  → application : « $nom », puis fichiers en secours");

purge_all_caches();
// Contrôle : une valeur écrite dans un cache « application » doit se relire.
$cache = cache::make('core', 'config');
$cache->set('pftmh_test', 'ok');
cli_writeln('Contrôle : lecture du cache core/config = ' . var_export($cache->get('pftmh_test'), true));
$cache->delete('pftmh_test');
cli_writeln('Terminé.');
