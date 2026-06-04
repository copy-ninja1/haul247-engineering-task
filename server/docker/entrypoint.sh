#!/usr/bin/env bash
set -euo pipefail

cd /var/www/html

if [[ ! -f .env ]]; then
  cp .env.example .env
fi

if [[ ! -d vendor ]]; then
  composer install --no-interaction --prefer-dist
fi

if ! grep -q '^APP_KEY=base64:' .env; then
  php artisan key:generate --force --no-interaction
fi

if ! grep -q '^JWT_SECRET=' .env || grep -q '^JWT_SECRET=$' .env; then
  php artisan jwt:secret --force --no-interaction
fi

echo "Waiting for MySQL at ${DB_HOST:-mysql}:${DB_PORT:-3306}..."
until php -r "
  new PDO(
    'mysql:host=' . getenv('DB_HOST') . ';port=' . (getenv('DB_PORT') ?: '3306'),
    getenv('DB_USERNAME') ?: 'root',
    getenv('DB_PASSWORD') ?: ''
  );
" 2>/dev/null; do
  sleep 2
done

if [[ "${RUN_MIGRATIONS:-false}" == "true" ]]; then
  php artisan migrate --force --no-interaction
  php artisan db:seed --force --no-interaction
else
  php artisan migrate --force --no-interaction
fi

exec "$@"
