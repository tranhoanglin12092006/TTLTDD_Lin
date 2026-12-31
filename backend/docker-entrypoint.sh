#!/usr/bin/env sh
set -e

# Táº¡o symlink storage náº¿u chÆ°a cÃ³
php artisan storage:link 2>/dev/null || true

# Cháº¡y migration database (TiDB Cloud / MySQL)
php artisan migrate --force

# Náº¿u báº­t DB_SEED_ON_BOOT=true á»Ÿ láº§n deploy Ä‘áº§u tiÃªn thÃ¬ seed dá»¯ liá»‡u máº«u
if [ "${DB_SEED_ON_BOOT:-false}" = "true" ]; then
  php artisan db:seed --force || true
fi

php artisan optimize:clear
php artisan config:cache
php artisan route:cache

PORT_TO_USE="${PORT:-8000}"
echo "Starting MilkyWay Cafe Laravel server on 0.0.0.0:${PORT_TO_USE}"
exec php -S "0.0.0.0:${PORT_TO_USE}" -t public
