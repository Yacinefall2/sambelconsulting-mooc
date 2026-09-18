#!/usr/bin/env bash
# Régénère les badges et les fonds d'attestation/certificat à partir des sources Python.
# Usage (depuis mooc-pftmh-docker/) : bash assets/sources/generer.sh
# Prérequis : python 3 et Docker (rendu SVG → PNG dans un conteneur alpine jetable).
set -euo pipefail
cd "$(dirname "$0")/.."
python sources/generer_badges.py badges logos/sambel-consulting.png logos/enabel-detoure.png
rendu() {  # $1 = dossier, $2.. = "nom largeur hauteur"
  local dir="$1"; shift
  local cmds=""
  for spec in "$@"; do set -- $spec; cmds+="rsvg-convert -w $2 -h $3 /d/$1.svg -o /d/$1.png; "; done
  MSYS_NO_PATHCONV=1 docker run --rm -v "$(cd "$dir" && pwd -W 2>/dev/null || pwd):/d" alpine:3.20 \
    sh -c "apk add --no-cache rsvg-convert font-dejavu >/dev/null 2>&1; $cmds"
}
rendu badges "badge-module 512 512" "badge-certification 512 512"
python sources/generer_fonds.py certificats badges
rendu certificats "fond-attestation 2970 2100" "fond-certificat 2970 2100"
echo "Badges et fonds régénérés."
