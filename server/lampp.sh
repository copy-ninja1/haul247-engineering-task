#!/usr/bin/env bash
# Run Artisan with PHP 8.4 (required for Laravel 13). LAMPP's PHP 8.2 is too old.
set -euo pipefail
PHP_BIN="${PHP_BIN:-/usr/bin/php8.4}"
ROOT="$(cd "$(dirname "$0")" && pwd)"
cd "$ROOT"
if [[ ! -x "$PHP_BIN" ]]; then
  echo "PHP 8.4 not found at $PHP_BIN. Install php8.4-cli or set PHP_BIN." >&2
  exit 1
fi
exec "$PHP_BIN" artisan "$@"
