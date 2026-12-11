#!/usr/bin/env bash
# Gera build/pkg_sitemap-<versão>.zip, instalável pelo Gerenciador de Extensões do Joomla 6.
set -euo pipefail
cd "$(dirname "$0")"
VERSION=$(grep -oP '(?<=<version>)[^<]+' pkg_sitemap.xml)
TMP=$(mktemp -d); trap 'rm -rf "$TMP"' EXIT
mkdir -p build "$TMP/packages"
(cd com_sitemap && zip -qr "$TMP/packages/com_sitemap.zip" .)
(cd plg_system_sitemap && zip -qr "$TMP/packages/plg_system_sitemap.zip" .)
cp pkg_sitemap.xml script.php "$TMP/"
rm -f "build/pkg_sitemap-$VERSION.zip"
(cd "$TMP" && zip -qr "$OLDPWD/build/pkg_sitemap-$VERSION.zip" .)
echo "$PWD/build/pkg_sitemap-$VERSION.zip"
