#!/bin/sh
set -e
cd /app

# /app/storage is a volume: recreate Laravel's folders on first start.
mkdir -p storage/app/public storage/app/private \
         storage/framework/cache/data storage/framework/sessions storage/framework/views \
         storage/logs storage/database

# Secrets are generated once and kept in the volume, so nothing has to be
# configured by hand. Set APP_KEY / REVERB_* yourself to override them.
if [ -z "$APP_KEY" ]; then
    [ -f storage/.app_key ] || php -r 'echo "base64:".base64_encode(random_bytes(32));' > storage/.app_key
    APP_KEY="$(cat storage/.app_key)"
    export APP_KEY
fi

if [ -z "$REVERB_APP_KEY" ]; then
    [ -f storage/.reverb ] || php -r 'echo random_int(100000, 999999), "\n", bin2hex(random_bytes(10)), "\n", bin2hex(random_bytes(20)), "\n";' > storage/.reverb
    REVERB_APP_ID="$(sed -n 1p storage/.reverb)"
    REVERB_APP_KEY="$(sed -n 2p storage/.reverb)"
    REVERB_APP_SECRET="$(sed -n 3p storage/.reverb)"
    export REVERB_APP_ID REVERB_APP_KEY REVERB_APP_SECRET
fi

if [ "$DB_CONNECTION" = "sqlite" ] && [ ! -f "$DB_DATABASE" ]; then
    touch "$DB_DATABASE"
fi

php artisan migrate --force
php artisan optimize || echo "optimize failed — running without caches"

exec "$@"
