#!/bin/sh
set -e

if [ "$1" = "php-fpm" ]; then
    php artisan migrate --force
    php artisan optimize
fi

exec "$@"
