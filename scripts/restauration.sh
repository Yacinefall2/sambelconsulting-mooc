#!/usr/bin/env bash
# Lot 6 — Restauration de la plateforme depuis une sauvegarde chiffrée (scripts/sauvegarde.sh).
#
# Remet en place la base MySQL et les fichiers moodledata, puis vide les caches. Objectif du plan
# d'action : restauration complète sur une installation vierge en moins de 4 heures.
#
# Usage :
#   bash scripts/restauration.sh sauvegardes/pftmh-20260923-0300
#   COMPOSE="docker compose -f docker-compose.prod.yml" bash scripts/restauration.sh <préfixe>
#
# ATTENTION : écrase la base et les fichiers existants. Demande une confirmation, sauf avec
# l'option --sans-confirmation (restauration automatisée, test).

set -euo pipefail

# Git Bash (Windows) convertit les chemins « /var/www/... » en chemins Windows avant de les passer
# à Docker : ces deux variables le neutralisent. Sans effet sous Linux (VPS).
export MSYS_NO_PATHCONV=1 MSYS2_ARG_CONV_EXCL='*'

cd "$(dirname "$0")/.."
# ENV_FILE : autre fichier que .env (essai local de la pile de production, par exemple).
ENV_FILE=${ENV_FILE:-.env}
[ -f "$ENV_FILE" ] || { echo "Fichier $ENV_FILE introuvable." >&2; exit 1; }
set -a; . "./$ENV_FILE"; set +a

PREFIXE=${1:-}
CONFIRME=0
[ "${2:-}" = "--sans-confirmation" ] && CONFIRME=1
COMPOSE=${COMPOSE:-docker compose}

if [ -z "$PREFIXE" ]; then
  echo "Usage : bash scripts/restauration.sh <préfixe de la sauvegarde> [--sans-confirmation]" >&2
  echo "Sauvegardes disponibles :" >&2
  ls -1 sauvegardes/*.manifeste 2>/dev/null | sed 's/\.manifeste$//; s/^/  /' >&2 || echo "  (aucune)" >&2
  exit 1
fi
BASE_ENC="$PREFIXE-base.sql.gz.enc"
DATA_ENC="$PREFIXE-moodledata.tar.gz.enc"
for f in "$BASE_ENC" "$DATA_ENC"; do
  [ -f "$f" ] || { echo "Fichier manquant : $f" >&2; exit 1; }
done
if [ -z "${BACKUP_PASSPHRASE:-}" ]; then
  echo "BACKUP_PASSPHRASE absente du fichier .env : déchiffrement impossible." >&2
  exit 1
fi

echo "→ Restauration depuis $PREFIXE"
[ -f "$PREFIXE.manifeste" ] && sed 's/^/   /' "$PREFIXE.manifeste"

if [ "$CONFIRME" = "0" ]; then
  printf "\nLa base et les fichiers actuels seront ÉCRASÉS. Taper « restaurer » pour continuer : "
  read -r reponse
  [ "$reponse" = "restaurer" ] || { echo "Annulé."; exit 1; }
fi

dechiffrer() {  # fichier chiffré → sortie standard
  openssl enc -d -aes-256-cbc -pbkdf2 -iter 200000 -pass env:BACKUP_PASSPHRASE -in "$1"
}

debut=$(date +%s)

echo "  démarrage de la base…"
$COMPOSE up -d mysql
# Attendre que la base accepte vraiment une requête : au tout premier démarrage, MySQL répond
# au ping avant d'avoir fini de créer ses comptes.
pret=0
for _ in $(seq 1 60); do
  if $COMPOSE exec -T mysql sh -c 'mysql -u root -p"$MYSQL_ROOT_PASSWORD" -e "select 1"' >/dev/null 2>&1; then
    pret=1; break
  fi
  sleep 5
done
[ "$pret" = "1" ] || { echo "La base de données ne répond pas." >&2; exit 1; }

echo "  base de données…"
dechiffrer "$BASE_ENC" | gunzip \
  | $COMPOSE exec -T mysql sh -c 'exec mysql -u root -p"$MYSQL_ROOT_PASSWORD" --default-character-set=utf8mb4'

echo "  fichiers moodledata…"
$COMPOSE up -d php
$COMPOSE exec -T php sh -c 'rm -rf /var/www/moodledata/* /var/www/moodledata/.[!.]* 2>/dev/null; mkdir -p /var/www/moodledata'
dechiffrer "$DATA_ENC" | gunzip \
  | $COMPOSE exec -T php sh -c 'exec tar -C /var/www/moodledata -xf -'
$COMPOSE exec -T php sh -c 'chown -R www-data:www-data /var/www/moodledata'

echo "  mise à jour de la base si le code est plus récent…"
$COMPOSE exec -T php php /var/www/moodle/admin/cli/upgrade.php --non-interactive >/dev/null

echo "  caches Redis et purge…"
$COMPOSE up -d redis >/dev/null 2>&1 || true
$COMPOSE exec -T php php /var/www/scripts/lot6-cache-redis.php >/dev/null
$COMPOSE exec -T php php /var/www/moodle/admin/cli/purge_caches.php

# Les commandes ci-dessus tournent en root dans le conteneur : les caches créés doivent
# redevenir accessibles à l'utilisateur du serveur web (www-data).
$COMPOSE exec -T php sh -c 'chown -R www-data:www-data /var/www/moodledata'

echo "  démarrage complet…"
$COMPOSE up -d

echo "→ Restauration terminée en $(( ($(date +%s) - debut) / 60 )) min $(( ($(date +%s) - debut) % 60 )) s"
$COMPOSE exec -T php php -r 'define("CLI_SCRIPT",1); require "/var/www/moodle/config.php";
  echo "   site : $CFG->wwwroot\n   comptes : ", $DB->count_records("user", ["deleted" => 0]),
       "\n   cours : ", $DB->count_records("course") - 1, "\n";'
