#!/bin/bash
set -e

PORT_NUMBER=${PORT:-10000}
sed -i "s/PORT/$PORT_NUMBER/g" /etc/nginx/nginx.conf

SQLITE_PATH="/var/www/storage/database.sqlite"
if [ ! -f "$SQLITE_PATH" ]; then
    echo "Creando base de datos SQLite inicial..."
    touch "$SQLITE_PATH"
    chown www-data:www-data "$SQLITE_PATH"
fi

echo "Optimizando la caché de Laravel..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "Ejecutando migraciones en SQLitexd"
php artisan migrate --force

echo "Iniciando servicios web..."
exec /usr/bin/supervisord -c /etc/supervisord.conf