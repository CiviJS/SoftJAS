# Despliegue (Docker / Render)

El `Dockerfile` hace un build en dos etapas:

1. **builder**: instala dependencias de Composer (sin dev) y npm, y ejecuta `npm run build` (por eso `public/build` no se sube al repositorio).
2. **runtime**: PHP-FPM + Nginx + Supervisor, con OPcache.

Al arrancar, `docker/entrypoint.sh`:

1. Ajusta el puerto de Nginx a `$PORT` (Render lo inyecta).
2. Cachea configuración, rutas, vistas y eventos.
3. Aplica migraciones **sin borrar datos** (`migrate --force`).
4. Crea el administrador si no existe (`UserSeeder`; nunca modifica uno existente).
5. Opcionalmente carga datos de demostración.

## Variables de entorno

| Variable | Producción | Notas |
|---|---|---|
| `APP_ENV` | `production` | Activa HTTPS forzado y HSTS |
| `APP_DEBUG` | `false` | **Obligatorio** |
| `APP_KEY` | `base64:…` | `php artisan key:generate --show` |
| `APP_URL` | `https://tu-dominio` | |
| `APP_LOCALE` | `es` | |
| `DB_CONNECTION` | `pgsql` | Más `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` (o `DB_URL`) |
| `SESSION_DRIVER` | `database` | |
| `SESSION_ENCRYPT` | `true` | |
| `SESSION_SECURE_COOKIE` | `true` | |
| `CACHE_STORE` | `database` | Necesita locks para la idempotencia |
| `LOG_LEVEL` | `warning` | |
| `ADMIN_NAME` / `ADMIN_EMAIL` / `ADMIN_PASSWORD` | — | Si `ADMIN_PASSWORD` va vacío, la contraseña generada sale **una vez** en el log del despliegue |
| `RESET_DB_ON_DEPLOY` | `false` | `true` ejecuta `migrate:fresh`: **borra toda la base**. Solo para demos |
| `SEED_DEMO_DATA` | `false` | `true` carga máquinas, materiales y productos de ejemplo (los seeders no duplican si ya hay datos) |

## Cambio importante respecto a la v1.2

Antes el entrypoint ejecutaba `php artisan migrate:fresh --seed --force` en **cada** despliegue: cada actualización borraba todos los datos y recreaba el admin con la contraseña `12345678`. Ahora:

- Los datos se conservan entre despliegues.
- Si la instancia ya tenía el usuario `admin@planta.com` con esa contraseña, **cámbiala** (`php artisan tinker` → `User::where('email', 'admin@planta.com')->first()->update(['password' => 'nueva-clave'])`).
- Para mantener el comportamiento de demo, define `RESET_DB_ON_DEPLOY=true` y `SEED_DEMO_DATA=true`.

## Migraciones nuevas de la v1.4

- `2026_11_30_000002_add_disposal_to_inventory_movements_table`: `type` de enum a string (en PostgreSQL elimina la restricción CHECK), agrega `reason` e índice. No modifica datos.
- `2026_11_30_000003_create_machine_images_table`: fotos de máquinas.

La imagen de Docker ahora incluye GD con WebP: **hay que reconstruirla** (Render lo hace solo al desplegar desde el repo).

## Migraciones nuevas de la v1.3

- `2026_11_30_000001_add_notes_to_products_table`: agrega `products.notes` (nullable). Es segura sobre datos existentes.

## Actualizar dependencias

```bash
composer update      # respeta las restricciones de composer.json
npm update
composer audit && npm audit
php artisan test
```
