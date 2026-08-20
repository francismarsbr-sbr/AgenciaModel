#!/usr/bin/env bash
set -euo pipefail

export PORT="${PORT:-10000}"
export DB_URL="${DB_URL:-${DATABASE_URL:-}}"
export DB_CONNECTION="${DB_CONNECTION:-pgsql}"

# Sustituye ${PORT} en configs de Apache
sed -i "s/\${PORT}/${PORT}/g" /etc/apache2/ports.conf
sed -i "s/\${PORT}/${PORT}/g" /etc/apache2/sites-available/000-default.conf

php artisan config:cache || true
php artisan route:cache || true
php artisan view:cache || true
php artisan storage:link || true
php artisan migrate --force

exec apache2-foreground
