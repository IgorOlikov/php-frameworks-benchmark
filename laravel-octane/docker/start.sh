#!/bin/sh
set -eu
php artisan config:cache
php artisan route:cache
php artisan migrate --force
php artisan catalog:create-search-index
exec php artisan octane:start --server=swoole --host=0.0.0.0 --port=9501 --workers="${OCTANE_WORKERS:-12}" --task-workers=0 --max-requests=10000
