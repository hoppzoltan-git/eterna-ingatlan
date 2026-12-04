#!/usr/bin/env bash
# Tömörített (minify) CSS/JS készítése. Futtatás: tools/build.sh  (kell hozzá: npx esbuild)
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
T="$ROOT/wordpress/eterna"
P="$ROOT/wordpress/eterna-ingatlan"
ESB="${ESBUILD:-npx --yes esbuild@0.24}"
mkdir -p "$T/assets/dist" "$P/assets/dist"
# Betűk + stíluslap egy fájlban; a betűk útvonalát az új helyhez igazítjuk.
{ sed 's#url(fonts/#url(../fonts/#g' "$T/assets/fonts.css"; sed '1,/\*\//d' "$T/style.css"; } > "$T/assets/dist/eterna.css"
$ESB "$T/assets/dist/eterna.css" --minify --loader:.css=css --log-level=warning --outfile="$T/assets/dist/eterna.min.css"
rm "$T/assets/dist/eterna.css"
$ESB "$T/assets/theme.js" --minify --target=es2017 --log-level=warning --outfile="$T/assets/dist/theme.min.js"
$ESB "$P/assets/front.js" --minify --target=es2017 --log-level=warning --outfile="$P/assets/dist/front.min.js"
ls -la "$T/assets/dist" "$P/assets/dist"
