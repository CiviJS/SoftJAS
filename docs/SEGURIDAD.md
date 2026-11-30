# Seguridad

## Controles implementados

| Riesgo | Control | Dónde |
|---|---|---|
| Acceso sin sesión | Todas las rutas internas bajo `auth`; invitados → `/login` | `routes/web.php`, `bootstrap/app.php` |
| Acciones fuera del rol | Permisos centralizados en `User::PERMISSIONS` → Gates; middleware `can:` en las rutas, `@can` en las vistas y `authorize()` en `UserRequest`. Una URL escrita a mano devuelve 403 | `User`, `AppServiceProvider::configureGates`, `routes/web.php` |
| Escalada de privilegios | Solo el superusuario gestiona cuentas; nadie puede crear otro superusuario ni quitarle el rol o desactivar al existente | `UserService`, `UserRequest` |
| Cuentas dadas de baja | `is_active=false` bloquea el login y el middleware `active` cierra la sesión en la siguiente petición; las cuentas no se borran para conservar la trazabilidad | `EnsureUserIsActive`, `AuthController` |
| Toma del primer acceso | `/setup` solo existe con la tabla `users` vacía (404 después); lock de caché + transacción evitan dos superusuarios simultáneos; throttle propio | `SetupController`, `UserService::createFirstSuperAdmin` |
| Contraseñas débiles | Mínimo 10 caracteres con letras y números en el primer acceso; el cambio de contraseña pide la actual | `SetupRequest`, `PasswordRequest` |
| Fuerza bruta en login | 5 intentos/min por correo+IP y 20/min por IP; aviso en el formulario | `AppServiceProvider::configureRateLimiting`, `throttle:login` |
| Enumeración de usuarios | Mensaje de error genérico; los fallos se registran en el log sin la contraseña | `AuthController::login` |
| Fijación de sesión | `session()->regenerate()` al ingresar; `invalidate()` + nuevo token CSRF al salir | `AuthController` |
| CSRF | `@csrf` en todos los formularios (middleware web de Laravel) | Vistas |
| XSS | Salida con `{{ }}` (escapado); sin `{!! !!}` con datos de usuario | Vistas |
| Asignación masiva | `$fillable` explícito; los servicios arman los arreglos campo a campo | Modelos / servicios |
| Entrada inválida | FormRequest con tipo, `max`, `exists` (sin registros desactivados) y fechas no futuras | `app/Http/Requests` |
| Doble envío | Llave de idempotencia por usuario + lock; botón deshabilitado al enviar | `IdempotencyMiddleware`, `app.js` |
| Condiciones de carrera en stock | Transacción + `lockForUpdate` en cada movimiento y anulación | `InventoryMovementService` |
| Clickjacking | `X-Frame-Options: DENY` y `frame-ancestors 'none'` | `SecurityHeaders` |
| MIME sniffing / referrer / APIs | `nosniff`, `Referrer-Policy`, `Permissions-Policy`, `COOP` | `SecurityHeaders` |
| HTTPS | `URL::forceScheme('https')` y HSTS en producción | `AppServiceProvider`, `SecurityHeaders` |
| Cabecera Host falsificada tras el proxy | Se confía en `X-Forwarded-For/Proto/Port`, **no** en `X-Forwarded-Host` | `bootstrap/app.php` |
| Cadena de suministro (frontend) | Sin scripts de CDN: Tailwind, Alpine y la fuente se compilan y sirven desde el propio dominio | `vite.config.js`, `app.js` |
| Dependencias vulnerables | `composer audit` y `npm audit` en 0 al cerrar la v1.3 | `composer.lock`, `package-lock.json` |
| Credenciales por defecto | Sin contraseña fija en el código; el admin sale de `ADMIN_*` o se genera aleatoria | `UserSeeder`, `config/app.php` |
| Pérdida de datos al desplegar | `migrate --force` por defecto; `migrate:fresh` solo con `RESET_DB_ON_DEPLOY=true` | `docker/entrypoint.sh` |
| Trazabilidad | `created_by` (FK a `users`) en movimientos, mantenimientos, materiales, productos, máquinas y clasificaciones; `annulled_by` en anulaciones. Anulaciones por soft delete (no se pierde nada) | Trait `RecordsCreator`, `InventoryMovementService::annulMovement` |

## Checklist de producción

- [ ] `APP_ENV=production` y `APP_DEBUG=false`
- [ ] `APP_KEY` generada y guardada como secreto (no en el repositorio)
- [ ] `APP_URL` con `https://`
- [ ] `SESSION_SECURE_COOKIE=true`, `SESSION_ENCRYPT=true`
- [ ] `CACHE_STORE` con soporte de locks (`database` o `redis`)
- [ ] `ADMIN_PASSWORD` fuerte, o leer la generada en el log del primer despliegue y cambiarla
- [ ] `RESET_DB_ON_DEPLOY=false` y `SEED_DEMO_DATA=false`
- [ ] Base de datos con usuario propio (sin permisos de superusuario) y respaldos automáticos
- [ ] `composer audit` y `npm audit` sin hallazgos antes de cada despliegue

## Riesgos pendientes (no cubiertos en la v2.0)

1. **Sin recuperación de contraseña** por correo. Si alguien la olvida, el superusuario le asigna una temporal desde **Usuarios**. Si el superusuario pierde la suya: `php artisan tinker` → `User::where('role', 'superadmin')->first()->update(['password' => Hash::make('...')])`.
2. **CSP sin `script-src`.** La política actual cubre frames, `base-uri`, `form-action` y `object-src`. Para restringir scripts hay que mover los `x-data` restantes a componentes `Alpine.data()` en `app.js` y usar el build CSP de Alpine.
3. **Sin doble factor (2FA)** para el superusuario.
4. **Registros anteriores a la v2.0** no tienen `created_by`: se muestran como "Sistema" o con el texto de responsable que ya tenían.
