# Arquitectura de POLYMERS JAS

## 1. Patrón general

MVC tradicional de Laravel con una capa extra de **servicios**. El orden en que fluye una petición:

```
Ruta (routes/web.php, middleware auth + active + idempotent + can:<permiso>)
  → FormRequest   valida y normaliza la entrada
  → Controller    orquesta: llama al servicio, decide la respuesta (vista o redirect + mensaje)
  → Service       lógica de negocio dentro de DB::transaction
  → Model         Eloquent, relaciones, accesores de estado
  → Vista Blade   extiende layouts/app
```

Reglas que sostienen el diseño:

| Capa | Hace | No hace |
|---|---|---|
| Controller | Inyecta servicios por constructor, captura excepciones de negocio y las convierte en `withErrors(['error' => …])` | Consultas complejas, cálculos de stock |
| Service | Una responsabilidad (inventario, máquinas, mantenimientos…). Las escrituras van en `DB::transaction` | Llamar a otros controladores |
| FormRequest | Reglas + `attributes()` con nombres en español | Lógica de negocio |
| Model | `$fillable`, `$casts`, relaciones, accesores (`maintenance_status`, `oil_status`) | Modificar otros modelos |

> Las lecturas simples no necesitan `DB::transaction`. Las escrituras que tocan más de una tabla, sí.

## 2. Módulos y rutas

| Módulo | Controller | Service | Rutas principales |
|---|---|---|---|
| Autenticación | `Auth\AuthController` | — | `GET/POST /login` (throttle), `POST /logout` |
| Primer acceso | `Auth\SetupController` | `UserService` | `GET/POST /setup` (solo con la base sin usuarios) |
| Usuarios y roles | `UserController` | `UserService` | `usuarios`, `usuarios/crear`, `usuarios/{user}/editar`, `roles`, `mi-cuenta`, `mi-cuenta/password` |
| Dashboard | `DashboardController` | `DashboardService` | `GET /` |
| Materia prima | `RawMaterialController` | `RawMaterialService` + `InventoryMovementService` | `/materia-prima`, `raw-materials/*`, `raw-materials/inventory/entry` |
| Clasificaciones | `TypeMaterialController` | `TypeMaterialService` | `type-materials` (resource) + `restore` + `force-delete` |
| Producto terminado | `ProductController` | `ProductService` | `products`, `products/create` |
| Movimientos (kardex) | `InventoryMovementController` | `InventoryMovementService` | `inventory/movements`, `…/{id}/annul` |
| Maquinaria | `MachineController` | `MachineService` | `machines/*`, `PATCH machines/{id}/status` |
| Mantenimientos | `MachineMaintenanceController` | `MaintenanceService` (+ evento) | `maintenances/*` |

Todas las rutas internas están bajo `['auth', 'active', 'idempotent']` y, dentro, en grupos `can:<permiso>`. No existe registro público de usuarios.

### 2.1 Roles y permisos

Una sola fuente de verdad: `User::PERMISSIONS` (permiso → roles). `AppServiceProvider::configureGates()` registra un Gate por permiso; las rutas usan `can:` y las vistas `@can`. `hasPermission()` exige además `is_active`.

| Permiso | Superusuario | Administrador | Operario |
|---|:-:|:-:|:-:|
| `operate` (ingresos, consumos, producción, despachos, desechos) | ✓ | ✓ | ✓ |
| `register-maintenance` | ✓ | ✓ | ✓ |
| `manage-catalog` (materiales, productos, máquinas, clasificaciones) | ✓ | ✓ | |
| `annul-movements` | ✓ | ✓ | |
| `view-users` | ✓ | ✓ | |
| `manage-users` | ✓ | | |

Para agregar un permiso: súmalo a `User::PERMISSIONS`, protege la ruta con `can:` y la vista con `@can`; el Gate se crea solo.

El superusuario es único: lo crea `/setup` (o `UserSeeder` desde `ADMIN_*`) y `UserService` impide crear otro, degradarlo o desactivarlo.

### 2.2 Trazabilidad

El trait `App\Models\Concerns\RecordsCreator` llena `created_by` con `auth()->id()` al crear y expone `creator()` (con `withDefault(['name' => 'Sistema'])`). Lo usan `InventoryMovement`, `MachineMaintenance`, `RawMaterial`, `Product`, `Machine` y `TypeMaterial`. Al anular, `InventoryMovementService::annulMovement` guarda `annulled_by` antes del soft delete. Las vistas lo muestran con `<x-user-chip>`; los listados cargan `creator` y `annuller` con eager loading.

## 3. Base de datos

```
type_materials ─1:N─ raw_materials ─┐
                                     ├─ morphMany ─ inventory_movements (kardex)
products ────────────────────────────┘
machines ─1:N─ machine_maintenances ─N:M─ raw_materials  (pivot maintenance_raw_material.cantidad_usada)
users (role, is_active, last_login_at) ─1:N─ created_by en cada tabla de negocio
sessions, cache, cache_locks, jobs
```

Detalle de columnas relevantes:

- **raw_materials**: `unidades` (envases físicos), `volumen_unitario` (contenido de cada envase), `unit_type` (`kg` | `l` | `ml`), `stock_total` (neto), `min_alert_unidades`. Soft delete.
- **products**: `stock_bultos`, `specification`, `notes`. Soft delete.
- **inventory_movements**: `type` (`entrada_mp`, `salida_mp`, `salida_mantenimiento`, `entrada_pt`, `salida_pt`), `movable_type/id` (polimórfico), `cantidad`, `volumen_unitario` (congelado al momento del movimiento), `neto` (cantidad exacta movida en la unidad del material; en un ingreso, consumo o desecho por peso es el peso declarado), `destination_or_source`, `responsible_user`, `movement_date`, `reason` (desechos), `created_by`, `annulled_by`. **Soft delete = movimiento anulado.**
- **machines**: `type`, `status` (`activa` | `mantenimiento` | `inactiva`), frecuencias en días y fechas de último mantenimiento / cambio de aceite. Soft delete.
- **machine_maintenances**: `type` (`Preventivo`, `Correctivo`, `Calibracion`, `Otro`), `description`, `responsible`. Soft delete.

## 4. Reglas de negocio

### 4.1 Stock (convención única)

- `stock_total` se guarda **en la misma unidad del material** (kg, L o ml). No hay conversiones.
- Neto de cualquier movimiento = `cantidad × volumen_unitario`.
- El stock **solo** cambia en `InventoryMovementService` (crear/editar fichas nunca lo toca). Al cambiar el contenido por envase de una ficha, el neto se recalcula sobre las unidades existentes.
- Cada operación bloquea la fila (`lockForUpdate`) dentro de la transacción para evitar carreras entre dos usuarios.
- Las salidas validan stock suficiente; si no alcanza se lanza una excepción y la transacción se revierte.

### 4.2 Anulación (contra-asiento)

`annulMovement()` aplica el efecto inverso (una entrada resta, una salida suma) y marca el movimiento con soft delete. Se bloquea si dejaría stock negativo (por ejemplo, anular una producción cuyos bultos ya se despacharon). Los movimientos anulados siguen visibles en el kardex, tachados.

### 4.2.1 Desechos

`desecho_mp` es una salida de materia prima con `reason` obligatorio (`InventoryMovement::DISPOSAL_REASONS`) y notas obligatorias. Se registra desde `RawMaterialController::storeDisposal` → `InventoryMovementService::registerMovement`. Anularlo devuelve el stock.

### 4.2.2 Fotos de maquinaria

`MachineImageService` valida que sea JPG/PNG/WebP real, rechaza más de 40 MP, corrige la orientación EXIF, reduce a 960 px y guarda WebP (calidad 78) en `machine_images.data` (base64). La relación `Machine::image()` nunca selecciona `data`; la ruta `machines.image` sirve los bytes con `Cache-Control: private, max-age=31536000, immutable` y ETag. La URL lleva `?v=<hash>`, así que una foto nueva invalida la caché sola. En el navegador, `resources/js/components/image-input.js` la comprime antes de subirla.

### 4.3 Mantenimientos y cambio de aceite

1. `MaintenanceService::createMaintenance` crea el registro dentro de una transacción.
2. Si el tipo es Preventivo, Correctivo o Calibración: la máquina pasa a `activa` y `last_maintenance_at` = fecha de la intervención.
3. Si hubo cambio de aceite se dispara `OilWasChanged`. El listener `UpdateMachineLastMaintenance` (síncrono, dentro de la misma transacción):
   - actualiza `last_OilChange_at`,
   - vincula el lubricante en la tabla pivote,
   - registra una `salida_mantenimiento` en el kardex (que descuenta el stock **una sola vez**).
4. Si el lubricante no alcanza, todo se revierte, incluido el mantenimiento.

Los lubricantes que ofrece el formulario son los materiales cuya clasificación tiene un slug que empieza por `lubricantes` (constante `MachineMaintenanceController::OIL_TYPE`).

> El listener se registra por **auto-descubrimiento** de Laravel (`app/Listeners`). El arreglo `$listen` de `App\Providers\EventServiceProvider` no tiene efecto porque esa clase extiende el `ServiceProvider` base; se deja como referencia. Verifica con `php artisan event:list`.

### 4.4 Semáforos de maquinaria (`App\Models\Machine`)

| Estado | Condición |
|---|---|
| `vencido` | Sin fecha registrada o días restantes < 0 |
| `proximo` | 0 a 15 días |
| `al_dia` | más de 15 días |
| `configuracion_pendiente` | sin frecuencia configurada |

El dashboard lista vencidas y próximas solo entre máquinas **activas**.

### 4.5 Clasificaciones

- No se puede enviar a la papelera una clasificación con materiales activos.
- No se puede eliminar definitivamente si algún material (aunque esté desactivado) la referencia: la FK es `RESTRICT`.

## 5. Idempotencia (doble clic)

`resources/js/app.js` agrega un UUID `X-Idempotency-Key` a cada formulario POST y deshabilita el botón al enviar. `IdempotencyMiddleware`:

- aísla la llave por usuario (o sesión) y valida su formato,
- toma un lock de caché, ejecuta una sola vez y guarda el redirect resultante por 1 hora,
- una repetición recibe el mismo redirect sin ejecutar el controlador,
- si la respuesta trae errores (validación o negocio) la llave se libera para permitir el reintento corregido.

Requiere un driver de caché con locks: `database`, `redis`, `file` o `memcached`.

## 6. Frontend

- Blade + Tailwind CSS 4 + Alpine.js, empaquetados con Vite (sin CDNs). La fuente IBM Plex Sans / Mono se sirve desde el propio dominio (`@fonts`). Paleta azul petróleo (`brand-*`, OKLCH) con neutros grafito.
- Animaciones solo CSS: transición nativa entre páginas (`@view-transition`, 140 ms), `.page-enter`, `.stagger`, `.chart-grow`, `.meter-fill`; todas se desactivan con `prefers-reduced-motion`.
- Tokens y clases de componentes en `resources/css/app.css`. Detalle en [AUDITORIA_UI.md](AUDITORIA_UI.md#sistema-de-diseño).
- Los formularios de confirmación usan `data-confirm="mensaje"` (no `onsubmit` en línea).
