#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$0")"

# Railway Postgres suele exponer DATABASE_URL
export DB_URL="${DB_URL:-${DATABASE_URL:-}}"
export DB_CONNECTION="${DB_CONNECTION:-pgsql}"

php artisan config:cache
php artisan route:cache || true
php artisan view:cache || true
php artisan storage:link || true
php artisan migrate --force

exec php artisan serve --host=0.0.0.0 --port="${PORT:-8000}"
