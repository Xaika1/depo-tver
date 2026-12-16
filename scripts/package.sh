#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
mkdir -p dist
rm -f dist/*.zip
(cd wp-content/themes && zip -qr ../../dist/depo-tver-theme.zip depo-tver -x '*.DS_Store')
(cd wp-content/plugins && zip -qr ../../dist/depo-core.zip depo-core -x '*.DS_Store')
(cd wp-content/plugins && zip -qr ../../dist/depo-sveden.zip depo-sveden -x '*.DS_Store')
(cd wp-content/plugins && zip -qr ../../dist/depo-cabinet.zip depo-cabinet -x '*.DS_Store')
ls -la dist
