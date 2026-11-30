#!/bin/bash
set -e

PORT_NUMBER=${PORT:-10000}
sed -i "s/PORT/$PORT_NUMBER/g" /etc/nginx/nginx.conf

# Temporales de nginx (subida de fotos) con permisos del usuario de los workers
mkdir -p /tmp/nginx
chown www-data:www-data /tmp/nginx

php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache

# ─── Base de datos ───────────────────────────────────────────────────────
# Por defecto SOLO se aplican migraciones pendientes: los datos de producción se conservan.
# RESET_DB_ON_DEPLOY=true reconstruye la base desde cero (BORRA TODO). Úsalo solo en demos.
if [ "${RESET_DB_ON_DEPLOY:-false}" = "true" ]; then
    echo "ATENCION: RESET_DB_ON_DEPLOY=true -> se borrará y recreará la base de datos."
    php artisan migrate:fresh --force
else
    php artisan migrate --force
fi

# Administrador inicial (idempotente: no modifica un usuario existente)
php artisan db:seed --class=UserSeeder --force

# Datos de demostración (máquinas, materiales, productos). Solo si se pide explícitamente.
if [ "${SEED_DEMO_DATA:-false}" = "true" ]; then
    php artisan db:seed --class=TypeMaterialSeeder --force
    php artisan db:seed --class=RawMaterialSeeder --force
    php artisan db:seed --class=ProductSeeder --force
    php artisan db:seed --class=MachineSeeder --force
    php artisan db:seed --class=InventoryMovementSeeder --force
    php artisan db:seed --class=RecentMovementsSeeder --force
fi

exec /usr/bin/supervisord -c /etc/supervisord.conf
