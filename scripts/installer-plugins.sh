#!/usr/bin/env bash
# Plugins Moodle additionnels, en versions figées (commit précis), compatibles Moodle 4.5.
#
# Le code Moodle (`moodle/`) n'est pas versionné : ce script est la trace reproductible des
# plugins ajoutés. Il clone chaque plugin à son emplacement, sur le commit indiqué, puis lance
# la mise à jour de la base Moodle. Idempotent : un plugin déjà au bon commit n'est pas touché.
#
# Usage : docker exec mooc_php bash /var/www/scripts/installer-plugins.sh
#         (construction de l'image de production : --sans-maj, sans base de données)
#
# Plugins (source : annuaire moodle.org, versions déclarées compatibles 4.5) :
#   mod_customcert  4.4.14      attestations PDF avec QR code  (cahier des charges §6.3, caractéristiques MOOC)
#   mod_attendance  2024082404  suivi des présences            (cahier des charges §6.3, caractéristiques MOOC)
#   block_sharing_cart 5.1 r1 (2026020901)  copie d'éléments entre cours  (cahier des charges §6.3)
#   availability_coursecompleted v4.4.2 (2024100700)  restriction par achèvement de cours
#                                   (certificat global : aucune condition native équivalente)

set -euo pipefail

MOODLE=${MOODLE:-/var/www/moodle}
PLUGINS_LOCAUX=${PLUGINS_LOCAUX:-/var/www/plugins}
SANS_MAJ=0
[ "${1:-}" = "--sans-maj" ] && SANS_MAJ=1

# chemin|dépôt|référence (tag ou branche)|commit attendu
PLUGINS=(
  "mod/customcert|https://github.com/mdjnelson/moodle-mod_customcert.git|v4.4.14|1708958fd627387a44c7d0ada88b90d94fb056b5"
  "mod/attendance|https://github.com/danmarsden/moodle-mod_attendance.git|MOODLE_405_STABLE|b0694031d8c15f5da14d16e6b300550fdd2746be"
  "blocks/sharing_cart|https://github.com/praxisdigital/moodle-block_sharing_cart.git|MOODLE_42_STABLE|72845fccac6a650c5bb206f4a37b990bd85f2aa8"
  "availability/condition/coursecompleted|https://github.com/ewallah/moodle-availability_coursecompleted.git|v4.4.2|0c42c281b01664ea5c9266273ff942f63c7ea625"
)

git config --global --add safe.directory '*' >/dev/null 2>&1 || true

for entry in "${PLUGINS[@]}"; do
  IFS='|' read -r path repo ref commit <<<"$entry"
  target="$MOODLE/$path"

  if [ -d "$target/.git" ] && [ "$(git -C "$target" rev-parse HEAD)" = "$commit" ]; then
    echo "= $path déjà au commit $commit"
    continue
  fi

  if [ -e "$target" ]; then
    echo "! $target existe mais n'est pas au commit attendu : intervention manuelle requise." >&2
    exit 1
  fi

  echo "→ $path : clonage de $repo ($ref)"
  git -c advice.detachedHead=false clone --quiet --branch "$ref" --single-branch "$repo" "$target"
  git -C "$target" -c advice.detachedHead=false checkout --quiet "$commit"
  echo "  commit $(git -C "$target" rev-parse --short HEAD) — $(grep -E "plugin->release" "$target/version.php" | head -1 | sed 's/^[^=]*= *//')"
done

# Plugins maison, versionnés dans plugins/ (montés en lecture seule sur /var/www/plugins) :
#   local_pftmh  accès automatique aux modules des apprenants inscrits en ligne (lot 5)
for source in "$PLUGINS_LOCAUX"/local_*; do
  [ -d "$source" ] || continue
  nom=$(basename "$source")
  target="$MOODLE/local/${nom#local_}"
  if [ -d "$target" ] && diff -rq "$source" "$target" >/dev/null 2>&1; then
    echo "= local/${nom#local_} à jour"
    continue
  fi
  echo "→ local/${nom#local_} : copie depuis plugins/$nom"
  rm -rf "$target"
  cp -r "$source" "$target"
done

if [ "$SANS_MAJ" = "1" ]; then
  echo "= Mise à jour de la base ignorée (--sans-maj)"
  exit 0
fi

echo "→ Mise à jour de la base Moodle"
php "$MOODLE/admin/cli/upgrade.php" --non-interactive
