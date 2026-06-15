#!/bin/bash
set -e

PORT_NUMBER=${PORT:-10000}
sed -i "s/PORT/$PORT_NUMBER/g" /etc/nginx/nginx.conf


php artisan config:cache
php artisan route:cache
php artisan view:cache

## esto debe REMOVERSE en produccion pq sino , si se actualiza el sistema en produccion -> chao base de datos
php artisan migrate:fresh --seed --force

which php-fpm || echo "No se encontro de forma global"

exec /usr/bin/supervisord -c /etc/supervisord.conf