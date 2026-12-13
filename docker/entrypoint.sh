#!/bin/sh
set -e

# /app/storage is a volume: recreate Laravel's folders on first start.
mkdir -p storage/app/public storage/app/private \
         storage/framework/cache/data storage/framework/sessions storage/framework/views \
         storage/logs storage/database

if [ "$DB_CONNECTION" = "sqlite" ] && [ ! -f "$DB_DATABASE" ]; then
    touch "$DB_DATABASE"
fi

if [ -z "$APP_KEY" ]; then
    echo "APP_KEY is missing. Generate one with:"
    echo "  docker compose run --rm app php artisan key:generate --show"
    echo "and put it in your .env file."
    exit 1
fi

if [ "$RUN_MIGRATIONS" = "true" ]; then
    php artisan migrate --force
fi

exec "$@"
