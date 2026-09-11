# Journal d'installation — Lot 0 : Socle technique reproductible

Ce journal trace, composant par composant, ce qui est installé et sa correspondance
exacte avec les exigences du Cahier des charges MOOC Biomédical ENABEL (mai 2026) et
du document technique de référence.

| Composant | Version installée | Exigence du cahier des charges | Conforme |
|---|---|---|---|
| Serveur web | Nginx 1.24 (image officielle `nginx:1.24`) | Nginx 1.24.x | ✅ |
| Runtime | PHP 8.2-FPM (image officielle `php:8.2-fpm`) | PHP 8.2-FPM | ✅ |
| Base de données | MySQL 8.0 (image officielle `mysql:8.0`) | MySQL 8.x, utf8mb4, InnoDB | ✅ |
| LMS | Moodle 4.5 LTS, branche `MOODLE_405_STABLE` | Moodle 4.5 LTS (support jusqu'à déc. 2027) | ✅ |
| Conteneurisation | Docker + Docker Compose | Décision D1 du plan d'action | ✅ |

## Réglages PHP appliqués (`docker/php/php.ini`)

| Réglage | Valeur | Exigence |
|---|---|---|
| `upload_max_filesize` | 512M | Cahier des charges §6.1 |
| `post_max_size` | 512M | Cohérent avec upload_max_filesize |
| `max_execution_time` | 300s | Cahier des charges §6.1 |
| `memory_limit` | 512M | Cahier des charges §6.1 |
| `opcache.enable` | 1 | Recommandé par la vérification serveur Moodle |
| `zend.exception_ignore_args` | On | Recommandé (sécurité) par la vérification serveur Moodle |
| `max_input_vars` | 5000 | Requis par la vérification serveur Moodle |

## Extensions PHP installées

mysqli, gd, intl, zip, xsl, soap, opcache, exif, sodium, mbstring, curl, xml, dom,
simplexml, iconv, ctype, fileinfo, filter, hash, json, tokenizer, pcre
(les six dernières sont incluses nativement dans l'image `php:8.2-fpm`).

## Base de données

- Moteur : InnoDB (par défaut sur MySQL 8)
- Jeu de caractères : `utf8mb4`
- Interclassement : `utf8mb4_unicode_ci`
- Préfixe des tables Moodle : `mdl_` (par défaut, réglé lors de l'installation web)

## Cron Moodle

Service dédié `cron`, dans le même environnement PHP que l'application, exécutant
`admin/cli/cron.php` toutes les 60 secondes. Sans ce service : aucun e-mail automatique,
aucun badge délivré, aucune sauvegarde planifiée — et l'absence est silencieuse (pas
d'erreur visible), d'où l'attention particulière à sa présence dès le Lot 0.

## Versionnement Git

Versionnés dans Git : `docker-compose.yml`, `docker/`, `.env.example`, `.gitignore`,
ce journal. Non versionnés (`.gitignore`) : `.env` (secrets), `/moodle/` (code tiers,
cloné séparément), `/moodledata/` (données, pas du code).

---

*Journal démarré le 10 septembre 2026. Une ligne est ajoutée à chaque composant
installé ou réglage modifié, dans l'ordre chronologique réel des opérations.*
