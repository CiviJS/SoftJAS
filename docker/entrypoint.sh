#!/bin/bash
set -e

PORT_NUMBER=${PORT:-10000}
sed -i "s/PORT/$PORT_NUMBER/g" /etc/nginx/nginx.conf

SQLITE_PATH="/var/www/storage/database.sqlite"
if [ ! -f "$SQLITE_PATH" ]; then
    touch "$SQLITE_PATH"
    chown www-data:www-data "$SQLITE_PATH"
fi

php artisan config:cache
php artisan route:cache
php artisan view:cache

php artisan migrate --force

# ESTA LÍNEA NOS DIRÁ LA RUTA EXACTA EN EL LOG
which php-fpm || echo "No se encontro de forma global"

exec /usr/bin/supervisord -c /etc/supervisord.conf