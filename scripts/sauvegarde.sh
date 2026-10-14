#!/usr/bin/env bash
# Lot 6 — Sauvegarde de la plateforme : base MySQL + fichiers moodledata, chiffrées.
#
# Conforme au cahier des charges (sauvegarde quotidienne, rétention 30 jours) et aux
# caractéristiques MOOC §3.4 et §4.2 (mysqldump nocturne, chiffrement AES-256, RTO < 4 h).
#
# Produit trois fichiers horodatés dans le dossier des sauvegardes :
#   pftmh-AAAAMMJJ-HHMM-base.sql.gz.enc        base de données
#   pftmh-AAAAMMJJ-HHMM-moodledata.tar.gz.enc  fichiers (cours, devoirs, attestations…)
#   pftmh-AAAAMMJJ-HHMM.manifeste              versions, tailles, empreintes SHA-256
#
# Chiffrement AES-256 avec la phrase secrète BACKUP_PASSPHRASE du fichier .env.
# SANS CETTE PHRASE, LES SAUVEGARDES SONT INUTILISABLES : la conserver hors du serveur.
#
# Usage (sur l'hôte, VPS ou poste de développement) :
#   bash scripts/sauvegarde.sh                      # sauvegarde complète
#   DESTINATION=/chemin bash scripts/sauvegarde.sh  # autre dossier de destination
# Restauration : scripts/restauration.sh

set -euo pipefail

# Git Bash (Windows) convertit les chemins « /var/www/... » en chemins Windows avant de les passer
# à Docker : ces deux variables le neutralisent. Sans effet sous Linux (VPS).
export MSYS_NO_PATHCONV=1 MSYS2_ARG_CONV_EXCL='*'

cd "$(dirname "$0")/.."
# ENV_FILE : autre fichier que .env (essai local de la pile de production, par exemple).
ENV_FILE=${ENV_FILE:-.env}
[ -f "$ENV_FILE" ] || { echo "Fichier $ENV_FILE introuvable." >&2; exit 1; }
set -a; . "./$ENV_FILE"; set +a

DESTINATION=${DESTINATION:-./sauvegardes}
RETENTION_JOURS=${BACKUP_RETENTION_JOURS:-30}
COMPOSE=${COMPOSE:-docker compose}
HORODATAGE=$(date +%Y%m%d-%H%M)
PREFIXE="$DESTINATION/pftmh-$HORODATAGE"

if [ -z "${BACKUP_PASSPHRASE:-}" ]; then
  echo "BACKUP_PASSPHRASE absente du fichier .env : sauvegarde non chiffrée refusée." >&2
  exit 1
fi

mkdir -p "$DESTINATION"
echo "→ Sauvegarde du $(date '+%d/%m/%Y %H:%M') vers $DESTINATION"

chiffrer() {  # lit sur l'entrée standard, écrit le fichier chiffré passé en argument
  openssl enc -aes-256-cbc -pbkdf2 -iter 200000 -salt -pass env:BACKUP_PASSPHRASE -out "$1"
}

# --- 1. Base de données (cohérente : --single-transaction sur InnoDB, sans blocage du site)
echo "  base de données…"
$COMPOSE exec -T mysql sh -c \
  'exec mysqldump -u root -p"$MYSQL_ROOT_PASSWORD" --single-transaction --quick --routines \
     --triggers --events --default-character-set=utf8mb4 --databases "$MYSQL_DATABASE"' \
  | gzip -9 | chiffrer "$PREFIXE-base.sql.gz.enc"

# --- 2. Fichiers moodledata (hors caches et sessions, reconstruits automatiquement)
echo "  fichiers moodledata…"
$COMPOSE exec -T php sh -c \
  'exec tar -C /var/www/moodledata -cf - --exclude=./cache --exclude=./localcache \
     --exclude=./sessions --exclude=./temp --exclude=./trashdir .' \
  | gzip -9 | chiffrer "$PREFIXE-moodledata.tar.gz.enc"

# --- 3. Manifeste : ce qu'il faut pour restaurer à l'identique
{
  echo "Sauvegarde PFTMH du $(date '+%d/%m/%Y à %H:%M:%S %Z')"
  echo "Version de Moodle : $($COMPOSE exec -T php sh -c "sed -n 's/.*release *= *.\\([^\\x27\"]*\\).*/\\1/p' /var/www/moodle/version.php | head -1" 2>/dev/null | tr -d '\r')"
  echo "Base : ${MYSQL_DATABASE:-moodle}"
  echo
  echo "Fichiers :"
  for f in "$PREFIXE-base.sql.gz.enc" "$PREFIXE-moodledata.tar.gz.enc"; do
    echo "  $(basename "$f") — $(du -h "$f" | cut -f1) — sha256 $(sha256sum "$f" | cut -d' ' -f1)"
  done
  echo
  echo "Restauration : bash scripts/restauration.sh $PREFIXE"
} > "$PREFIXE.manifeste"

# --- 4. Rétention : les sauvegardes de plus de N jours sont supprimées
supprimees=$(find "$DESTINATION" -maxdepth 1 -name 'pftmh-*' -type f -mtime "+$RETENTION_JOURS" -print -delete | wc -l)

echo "→ Terminé :"
sed 's/^/   /' "$PREFIXE.manifeste"
[ "$supprimees" -gt 0 ] && echo "   $supprimees fichier(s) de plus de $RETENTION_JOURS jours supprimé(s)"

# --- 5. Copie hors du serveur (le VPS n'a pas de NAS : une panne emporterait tout)
# Pas de --delete : une suppression accidentelle (ou malveillante) sur le VPS ne doit pas se
# propager à la copie distante. La rétention de la copie distante se gère de son côté.
if [ -n "${BACKUP_DESTINATION_DISTANTE:-}" ]; then
  echo "→ Copie vers $BACKUP_DESTINATION_DISTANTE"
  rsync -a "$DESTINATION"/ "$BACKUP_DESTINATION_DISTANTE"/
  echo "   copie terminée"
elif [ "${MOODLE_ENV:-}" = "prod" ]; then
  # En production, la copie hors serveur est obligatoire (audit du 13/10/2026) : la sauvegarde
  # locale est faite, mais le script sort en erreur pour que le journal du cron le signale.
  echo "ERREUR : BACKUP_DESTINATION_DISTANTE vide en production — aucune copie hors du serveur." >&2
  exit 2
else
  echo "   (BACKUP_DESTINATION_DISTANTE vide : pas de copie hors du serveur)"
fi
