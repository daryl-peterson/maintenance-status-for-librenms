#!/usr/bin/env bash
set -euo pipefail
slug=dpeterson-maintenance-status-for-librenms
out=$(realpath "${1:-.}")
cd "$(dirname "$0")/.."
tmp=$(mktemp -d)
trap 'rm -rf -- "$tmp"' EXIT
mkdir -p "$tmp/$slug/languages"
cp "$slug.php" admin.php branding.php calendar.php notices.php uninstall.php admin.{css,js} maintenance.{css,js} author.svg LICENSE readme.txt "$tmp/$slug/"
cp "languages/$slug.pot" "$tmp/$slug/languages/"
(cd "$tmp" && zip -qr "$slug.zip" "$slug")
(cd .wordpress-org && zip -q "$tmp/$slug-assets.zip" *.png)
cp "$tmp/"*.zip "$out/"
