#!/bin/sh
set -eu

if [ ! -f .env ]; then
    cp .env.example .env
fi

mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
rm -f bootstrap/cache/config.php
COMPOSER_ALLOW_SUPERUSER=1 composer install --no-interaction --prefer-dist --no-progress

if ! grep -q '^APP_KEY=.' .env; then
    php artisan key:generate
fi

php artisan migrate --no-interaction
php artisan db:seed --class=DemoSeeder --no-interaction
chown -R www-data:www-data storage bootstrap/cache
exec php-fpm -F
