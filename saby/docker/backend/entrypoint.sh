#!/bin/sh
set -e
cd /var/www/html

# The application key is generated on first start and kept in the storage volume.
if [ -z "$APP_KEY" ]; then
    if [ ! -s storage/app/private/.app_key ]; then
        php artisan key:generate --show > storage/app/private/.app_key
    fi
    APP_KEY="$(cat storage/app/private/.app_key)"
    export APP_KEY
fi

if [ "$1" = "php-fpm" ]; then
    until php -r 'new PDO("mysql:host=".getenv("DB_HOST").";port=".getenv("DB_PORT"), getenv("DB_USERNAME"), getenv("DB_PASSWORD"));' 2>/dev/null; do
        echo "waiting for the database..."
        sleep 2
    done

    php artisan config:cache
    php artisan view:cache
    php artisan migrate --force
    php artisan db:seed --force
    if [ "$SABY_DEMO_DATA" = "true" ]; then
        php artisan db:seed --class=DemoSeeder --force
    fi
    chown -R www-data:www-data storage bootstrap/cache
fi

exec "$@"
