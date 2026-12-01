# Registro de cambios

## v2.2 — 2026-12-02

- **Consumo y desecho por peso**: además del ingreso, el consumo de materia prima ("se cargaron 350 kg a la tolva") y el desecho ("se regaron 12 kg") se pueden registrar por peso o volumen exacto, en kg, toneladas, L o ml.
  - Los bultos son opcionales. Si no se informan, se estiman con el contenido por envase y nunca se descuentan más de los que hay en bodega.
  - Si se usa parte de un bulto, baja el peso pero no el conteo de bultos; el kardex lo muestra como "bulto abierto".
  - Se valida contra el stock en la unidad del material ("Stock insuficiente… Disponible: 50 kg"), y el formulario avisa antes de enviar.
  - La anulación devuelve exactamente lo que salió.
  - El producto terminado y el descuento de lubricante por mantenimiento siguen siendo por unidades.
- Una sola pieza para los tres formularios: el trait `HandlesWeightQuantity` (validación) y el parcial `raw_materials/partials/quantity-mode` (vista), ambos compartidos por el ingreso, el consumo y el desecho.
- Pruebas: **209 en verde** (+19, `WeightExitTest`).

## v2.1 — 2026-12-02

- **Nombre**: la aplicación pasa a llamarse **POLYMERS JAS**.
- **Ingreso por peso**: cuando la remisión dice el total (ej. "5 toneladas") y no cuántos bultos llegan, el ingreso se registra por peso o volumen exacto, en kg, toneladas, L o ml. Los bultos son opcionales: si no se informan, se estiman con el contenido por envase. El kardex muestra los kilos exactos como dato principal.
- **Carga inicial al crear un material**: el formulario de nuevo material tiene un bloque opcional "¿Llega material ahora?". La ficha y su ingreso se guardan juntos.
- Columna `inventory_movements.neto`: cada movimiento de materia prima guarda su neto exacto; la anulación revierte ese valor. Los movimientos anteriores se completan con cantidad × contenido.
- **Mensajes de validación**: las 80 reglas de Laravel que faltaban ya tienen su texto en español (antes salía, por ejemplo, `validation.password.letters`). `lang/es/auth.php` y `lang/es/passwords.php` nuevos.
- **Servidor**: corrección de errores 502. Se ampliaron los búferes de encabezados de nginx (iniciar sesión con "mantener sesión iniciada") y los temporales de subida pasaron a `/tmp/nginx` (fotos de máquinas). Supervisor reinicia PHP-FPM si se cae, y los errores de nginx salen en los logs de Render.
- Pruebas: **190 en verde**.

## v2.0 — 2026-12-01

- **Roles**: superusuario (único, el primer usuario), administrador y operario. Permisos centralizados en `User::PERMISSIONS` → Gates → `can:` en rutas y `@can` en vistas. Vista **Roles y permisos** (matriz).
- **Primer acceso** (`/setup`): si no hay usuarios, se crea el superusuario; luego la pantalla deja de existir.
- **Usuarios** (solo superusuario crea/edita): roles, contraseña temporal, desactivación (no se borran), último ingreso. **Mi cuenta** para cambiar la contraseña. Las cuentas desactivadas pierden el acceso en el siguiente clic.
- **Trazabilidad**: `created_by` en movimientos, mantenimientos, materiales, productos, máquinas y clasificaciones (trait `RecordsCreator`); `annulled_by` en anulaciones. El kardex, la bitácora y las fichas muestran quién registró y quién anuló.
- **Frontend**: paleta azul petróleo + neutros grafito, fuente IBM Plex Sans/Mono autoalojada, animaciones solo CSS (transición nativa entre páginas de 140 ms, entrada escalonada, barras que crecen; todo se apaga con "reducir movimiento"), textos unificados en "tú", nuevo login.
- Pruebas: **176 en verde** (+20: roles, usuarios, primer acceso, trazabilidad).

## v1.4 — 2026-11-30

### Nuevo

- **Desecho de materia prima** (`raw-materials/inventory/disposal`): sale del inventario con **motivo obligatorio** (dañado, vencido, contaminado, fuera de especificación, derrame, otro) y detalle de lo ocurrido. Queda en el kardex como `desecho_mp` y se puede anular (el stock vuelve). Cuenta como salida en la gráfica del dashboard.
- **Foto de cada máquina**: se comprime en el navegador (máx. 1600 px) y el servidor la re-codifica a WebP de máx. 960 px (~3–80 KB), eliminando EXIF. Se guarda en la base de datos (el disco de Render es efímero) y se sirve con caché de un año + ETag (304 en visitas repetidas). Los listados nunca cargan los bytes de la imagen.
- **Kardex rediseñado**: accesos rápidos para registrar (ingreso ↓, consumo ↑, producción, despacho, desecho), pestañas con conteo (entradas / salidas / desechos / anulados), búsqueda por material, producto, cliente o responsable, rango de fechas, línea de tiempo agrupada por día e íconos por tipo de movimiento. Cada nombre lleva al kardex de ese ítem.
- **Paginación propia** en todos los listados (números con elipsis en escritorio, "Página X de Y" en móvil) que conserva los filtros activos.
- **Filtros y búsqueda** en materia prima (estado, clasificación), productos (stock bajo), máquinas (estado, "con algo vencido") y mantenimientos (tipo, máquina).
- Bodega de materia prima con **barra de nivel de stock** y acciones directas (ingreso, desechar, kardex, editar); productos con resumen y accesos a producción/despacho prellenados.
- Bitácora de mantenimientos agrupada por mes.

### Infraestructura

- Migraciones: `inventory_movements.type` pasa de enum a string (+ columna `reason` e índice por fecha/tipo); tabla `machine_images`.
- Dockerfile: extensiones `gd` (JPEG + WebP), `exif` y `opcache` (antes OPcache estaba configurado pero no instalado); límites de subida de PHP (8 MB).
- Nginx: `client_max_body_size 10m` (antes cortaba en 1 MB), caché de un año para `/build/`, `server_tokens off`.

### Pruebas

**156 en verde** (60 unitarias + 96 de integración). Cobertura por área:

| Área | Archivo |
|---|---|
| Semáforos de mantenimiento y aceite (umbrales exactos) | `tests/Unit/Models/MachineStatusTest.php` |
| Slugs, etiquetas, scopes, foto versionada, contraseña oculta | `tests/Unit/Models/ModelHelpersTest.php` |
| Kardex: cada tipo de salida, anulación de cada tipo, volumen congelado, filtros, conteos, paginación | `tests/Unit/Services/InventoryMovementServiceTest.php` |
| Materia prima, clasificaciones, productos, máquinas (filtros, resúmenes, reglas de borrado) | `tests/Unit/Services/CatalogServicesTest.php` |
| Fotos: WebP, proporción, sin agrandar, transparencia, >40 MP, archivo falso, GIF, orientación EXIF | `tests/Unit/Services/MachineImageServiceTest.php` |
| Mantenimiento, listener del aceite, observer, métricas y gráfica del dashboard | `tests/Unit/Services/MaintenanceAndDashboardTest.php` |
| HSTS, llaves inválidas, lock concurrente, reenvío del mensaje, liberación por validación | `tests/Feature/MiddlewareTest.php` |
| Las 17 páginas con datos y con base vacía, segundas páginas, filtros inválidos, sin CDNs | `tests/Feature/ViewsRenderTest.php` |
| Reglas de cada FormRequest y mensajes en español | `tests/Feature/ValidationTest.php` |
| Seed completo y stock cuadrado con el kardex | `tests/Feature/SeedersConsistencyTest.php` |

Versión 1.4 inicial: 68 en verde (+10): desecho (stock, motivo, límite, anulación), filtros del kardex, paginación con filtros, optimización y caché de fotos, rechazo de archivos que no son imagen.

## v1.3 — 2026-11-30

### Errores corregidos (backend)

| Problema | Impacto | Corrección |
|---|---|---|
| `RawMaterialController::update` recibía `$rawMaterial` pero la ruta usa `{material}` | **Editar materia prima no guardaba nada** | Parámetro renombrado; prueba agregada |
| Cambio de aceite descontaba el lubricante **dos veces** (decrement manual en el listener + kardex) y el segundo descuento usaba el volumen de una unidad | Stock de lubricantes incorrecto | El listener solo registra el movimiento; `InventoryMovementService` descuenta una vez |
| Entradas en `ml` dividían el neto entre 1000; salidas y anulaciones no | `stock_total` inconsistente | Convención única: neto = cantidad × contenido, en la unidad del material |
| Lista de lubricantes vacía (buscaba "lubricantes & aceites") | Imposible registrar cambios de aceite con descuento | Búsqueda por slug `lubricantes*` |
| Movimientos anulados seguían mostrando "Anular" | Confusión / errores al reintentar | Uso de `trashed()` |
| `TypeMaterialRequest`: `unique` sin ignorar el propio registro | No se podía editar la descripción sin cambiar el nombre | `Rule::unique()->ignore()` |
| Ruta `force-delete` sin `withTrashed()` | "Eliminar definitivamente" daba 404 | `->withTrashed()` y validación de materiales que referencian el tipo |
| `TypeMaterialController::create` devolvía una vista inexistente | Error 500 en `/type-materials/create` | Redirige al formulario del índice |
| `MachineController::destroy` usaba `with('errors', …)` | Rompía `$errors` en las vistas | `with('error', …)` |
| Campo `type` de máquina se enviaba pero no se validaba ni guardaba | Dato perdido | Validación, `$fillable` y servicio |
| `products.notes` no existía en la base | Las notas de producto se perdían | Migración nueva |
| Observer de mantenimientos usaba columnas inexistentes | Error al eliminar un mantenimiento | Recalcula el último cambio de aceite desde la relación real |
| `DatabaseSeeder` ejecutaba `RawMaterialSeeder` dos veces y antes de crear los tipos | Materiales duplicados, slugs incoherentes | Orden correcto; seeders de demo idempotentes |
| El movimiento validaba `id` solo como entero | Errores 404/500 con ids inexistentes | `exists` sobre la tabla correcta según el tipo |
| Mantenimientos sin paginar | Lento con historial largo | Paginación de 12 |
| Mensajes de validación en inglés | | `lang/es` + `attributes()` en cada FormRequest |

### Seguridad

- Rate limit en login, mensaje genérico, registro de intentos fallidos.
- Middleware `SecurityHeaders` (X-Frame-Options, nosniff, Referrer-Policy, Permissions-Policy, CSP de frames/formularios, HSTS en producción).
- Proxies de confianza sin `X-Forwarded-Host`.
- Idempotencia aislada por usuario, formato de llave validado y sin "quemar" la llave cuando hay errores.
- `lockForUpdate` en movimientos y anulaciones.
- Fechas futuras rechazadas en movimientos, ingresos y mantenimientos.
- Admin sin contraseña fija (`ADMIN_*` o aleatoria); el seeder no sobrescribe un admin existente.
- El despliegue ya no ejecuta `migrate:fresh` (antes borraba la base en cada deploy).
- Sin scripts de CDN; `composer audit` y `npm audit` en 0 (dependencias actualizadas dentro de sus restricciones).

### Vistas

Rediseño de refinamiento con la skill *impeccable*: barra lateral responsive, accesibilidad (contraste, foco, labels, ARIA), sistema de tokens y componentes, hoja de vida en la edición de máquinas, vista previa del total en ingresos, totales por unidad en el dashboard. Detalle en [AUDITORIA_UI.md](AUDITORIA_UI.md).

### Arquitectura

- `DashboardService` (la lógica salió del controller).
- `InventoryMovementController` usa servicios en lugar de modelos directos.
- `RawMaterialService::deleteMaterial`, `MachineService::getMaintenanceLog`.
- Constantes `Machine::STATUSES`, `Machine::TYPES`, `Product::LOW_STOCK_BULTOS`.
- Componentes Blade `<x-page-header>`, `<x-back-link>`, `<x-field-error>`.

### Pruebas

De 19 pruebas (6 fallaban por el manifest de Vite) a **57 en verde**: seguridad, idempotencia, kardex, anulaciones, cambio de aceite, seeders y cada bug de esta lista.
