#!/bin/bash
set -e

PORT_NUMBER=${PORT:-10000}
sed -i "s/PORT/$PORT_NUMBER/g" /etc/nginx/nginx.conf

php artisan config:cache
php artisan route:cache
php artisan view:cache

php artisan migrate --seed --force

which php-fpm || echo "No se encontro de forma global"

exec /usr/bin/supervisord -c /etc/supervisord.conf