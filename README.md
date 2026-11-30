# SoftJAS

**Software de Jornada, Activos y Soporte** — plataforma web para controlar la operación diaria de una planta de extrusión de plásticos: inventario de materia prima y producto terminado, kardex de movimientos, maquinaria y hojas de vida de mantenimiento.

![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.3-777BB4?logo=php&logoColor=white)
![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-4-06B6D4?logo=tailwindcss&logoColor=white)
![Alpine.js](https://img.shields.io/badge/Alpine.js-3-8BC0D0?logo=alpinedotjs&logoColor=white)
![Pruebas](https://img.shields.io/badge/pruebas-176_en_verde-16a34a)

---

## Contenido

1. [Qué hace](#qué-hace)
2. [Módulos](#módulos)
3. [Tecnologías](#tecnologías)
4. [Puesta en marcha local](#puesta-en-marcha-local)
5. [Usuario administrador](#usuario-administrador)
6. [Comandos frecuentes](#comandos-frecuentes)
7. [Pruebas](#pruebas)
8. [Despliegue en Render](#despliegue-en-render)
9. [Arquitectura en 1 minuto](#arquitectura-en-1-minuto)
10. [Estructura del proyecto](#estructura-del-proyecto)
11. [Seguridad](#seguridad)
12. [Documentación](#documentación)

---

## Qué hace

SoftJAS reemplaza las planillas sueltas de bodega y mantenimiento por un único sistema donde:

- **Todo cambio de stock queda registrado** en un kardex (quién, cuándo, cuánto, desde dónde o hacia dónde). Nada se borra: un error se *anula* y el stock se revierte, pero el registro queda tachado para auditoría.
- **El stock se calcula solo**: al registrar un ingreso, consumo, producción, despacho o desecho, las existencias se actualizan en la misma operación.
- **Las alertas avisan antes del problema**: materiales por debajo de su mínimo, máquinas con mantenimiento o cambio de aceite vencido o próximo a vencer.
- **Un cambio de aceite descuenta el lubricante** del inventario automáticamente y queda en la hoja de vida del equipo.

## Módulos

| Módulo | Qué permite |
|---|---|
| **Dashboard** | Indicadores de materia prima (por unidad: kg, L, ml), producto terminado, disponibilidad de planta y movimientos de la semana. **Gráfica de entradas y salidas de los últimos 30 días** (materia prima y producto terminado) con detalle por día y vista de tabla. Alertas de reposición y de mantenimiento. |
| **Materia prima** | Fichas técnicas (unidad, contenido por envase, mínimo de alerta) y bodega con barra de nivel de stock. **Ingreso** de materia prima y **desecho** con motivo obligatorio (dañado, vencido, contaminado, fuera de especificación, derrame u otro). Filtros por estado y clasificación. |
| **Clasificaciones** | Tipos de material (resinas, lubricantes, empaques…) con papelera y restauración. |
| **Producto terminado** | Referencias con su stock en bultos y accesos directos para registrar producción y despacho. |
| **Kardex** | Línea de tiempo por día con un ícono por tipo de movimiento (ingreso ↓, consumo ↑, producción, despacho, mantenimiento, desecho). Pestañas con conteo, búsqueda, rango de fechas, kardex de un solo ítem y anulación. |
| **Maquinaria** | Equipos con **foto optimizada**, estado operativo, semáforos de mantenimiento y de cambio de aceite, y hoja de vida. |
| **Mantenimientos** | Bitácora agrupada por mes: preventivos, correctivos y calibraciones, con cambio de aceite opcional. |

Todas las vistas funcionan en celular, tienen paginación (que conserva los filtros), estados vacíos que indican el siguiente paso y navegación completa con teclado.

## Tecnologías

| Capa | Herramienta |
|---|---|
| Backend | Laravel 13 · PHP 8.3 |
| Frontend | Blade · Tailwind CSS 4 · Alpine.js 3 · compilados con Vite (sin CDNs externos) |
| Base de datos | SQLite en local · PostgreSQL en producción |
| Imágenes | GD (re-codificación a WebP) |
| Despliegue | Docker (PHP-FPM + Nginx + Supervisor) en Render |
| Pruebas | PHPUnit 12 |

## Puesta en marcha local

### Requisitos

- **PHP 8.3+** con las extensiones `pdo_sqlite`, `mbstring`, `openssl`, `fileinfo`, `gd` (con WebP) y `exif`.
- **Composer 2**.
- **Node.js 20+** con npm.

> **Windows con Laragon:** el PHP está en `C:\laragon\bin\php\php-8.3.x\`. Si `php` no se reconoce en la terminal, agrégalo al PATH o usa la terminal de Laragon.

### Pasos

```bash
# 1. Clonar e instalar dependencias
git clone <url-del-repositorio> SoftJAS
cd SoftJAS
composer install
npm install

# 2. Configurar el entorno (SQLite por defecto, no requiere servidor de base de datos)
cp .env.example .env
php artisan key:generate

# 3. Definir la contraseña del administrador en .env (ver la sección siguiente)
#    ADMIN_PASSWORD=una-clave-segura

# 4. Crear la base, las tablas, el administrador y los datos de demostración
touch database/database.sqlite          # en Windows (PowerShell): ni database/database.sqlite
php artisan migrate --seed

# 5. Compilar el frontend y levantar el servidor
npm run build
php artisan serve
```

Abre **http://127.0.0.1:8000** e ingresa con `ADMIN_EMAIL` y `ADMIN_PASSWORD`.

> Para desarrollar con recarga automática de estilos usa `composer dev`, que levanta en paralelo el servidor, la cola y Vite.

### Datos de demostración

`php artisan migrate --seed` carga una planta de ejemplo: 5 clasificaciones, 3 materias primas, 4 productos, 35 máquinas (algunas con mantenimiento vencido) y 30 días de movimientos para que la gráfica del dashboard tenga datos. Los movimientos de demostración pasan por el mismo servicio que la interfaz, así que el stock cuadra con el kardex.

Para empezar de cero: `php artisan migrate:fresh --seed`.

## Usuario administrador

El administrador inicial lo crea `Database\Seeders\UserSeeder` a partir de estas variables del `.env`:

```dotenv
ADMIN_NAME="Administrador Planta"
ADMIN_EMAIL=admin@planta.com
ADMIN_PASSWORD=una-clave-segura
```

- Si `ADMIN_PASSWORD` está vacío, se genera una contraseña aleatoria que se muestra **una sola vez** en la consola.
- Si el usuario ya existe, el seeder **no lo modifica**: un nuevo despliegue nunca cambia su contraseña.
- Para crearlo en cualquier momento: `php artisan db:seed --class=UserSeeder`.

**Primer acceso:** si la base no tiene usuarios, `/login` lleva a una pantalla para crear el **superusuario**. Esa cuenta (o la creada por el seeder) es la única que crea más usuarios, desde **Administración → Usuarios**.

| Rol | Puede |
|---|---|
| Superusuario | Todo, incluida la administración de usuarios. Es único. |
| Administrador | Catálogo (materiales, productos, máquinas, clasificaciones), anular movimientos, ver usuarios. |
| Operario | Registrar ingresos, consumos, producción, despachos, desechos y mantenimientos. |

Cada registro guarda **quién lo creó**, y cada anulación guarda quién la hizo. Las cuentas no se borran: se desactivan.

## Comandos frecuentes

| Comando | Para qué |
|---|---|
| `php artisan serve` | Servidor local en el puerto 8000 |
| `composer dev` | Servidor + cola + Vite en paralelo |
| `npm run build` | Compila CSS y JS a `public/build` |
| `php artisan migrate` | Aplica migraciones pendientes |
| `php artisan migrate:fresh --seed` | Reconstruye la base con datos de demostración (**borra todo**) |
| `php artisan db:seed --class=UserSeeder` | Crea el administrador si no existe |
| `php artisan test` | Ejecuta todas las pruebas |
| `./vendor/bin/pint` | Formatea el código PHP |
| `composer audit` · `npm audit` | Revisa vulnerabilidades en las dependencias |

## Pruebas

```bash
php artisan test                         # todo
php artisan test tests/Unit              # solo unitarias
php artisan test --filter=disposal       # por nombre de prueba
```

**176 pruebas** (60 unitarias + 116 de integración) sobre SQLite en memoria; no tocan tu base local.

| Qué se prueba | Dónde |
|---|---|
| Semáforos de mantenimiento y aceite, helpers de modelos | `tests/Unit/Models` |
| Kardex (cada tipo de movimiento y su anulación), catálogo, fotos, mantenimiento, dashboard | `tests/Unit/Services` |
| Cada controlador, login con límite de intentos, cabeceras de seguridad, idempotencia | `tests/Feature/*ControllerTest.php`, `SecurityTest`, `MiddlewareTest`, `IdempotencyTest` |
| Reglas de todos los formularios, con mensajes en español | `tests/Feature/ValidationTest.php` |
| Las 17 páginas cargan con datos y con la base vacía | `tests/Feature/ViewsRenderTest.php` |
| Los datos de demostración dejan el stock cuadrado con el kardex | `tests/Feature/SeedersConsistencyTest.php` |
| Roles y permisos, gestión de usuarios, primer acceso, cuentas desactivadas | `tests/Feature/UsersAndRolesTest.php` |
| Cada registro y anulación guarda quién lo hizo | `tests/Feature/TraceabilityTest.php` |

## Despliegue en Render

El proyecto se despliega con el `Dockerfile` del repositorio. El build compila el frontend, instala dependencias sin las de desarrollo y prepara PHP-FPM + Nginx. Al arrancar, `docker/entrypoint.sh`:

1. cachea configuración, rutas, vistas y eventos;
2. aplica las migraciones pendientes **sin borrar datos**;
3. crea el administrador si no existe.

Variables de entorno mínimas en Render:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:...                 # php artisan key:generate --show
APP_URL=https://tu-servicio.onrender.com
DB_CONNECTION=pgsql
DB_URL=postgresql://usuario:clave@host:5432/base
SESSION_DRIVER=database
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
ADMIN_EMAIL=admin@planta.com
ADMIN_PASSWORD=una-clave-segura
```

Opcionales para demostraciones: `SEED_DEMO_DATA=true` carga los datos de ejemplo y `RESET_DB_ON_DEPLOY=true` **borra y recrea la base en cada despliegue**. Detalle completo en [docs/DESPLIEGUE.md](docs/DESPLIEGUE.md).

> Las fotos de las máquinas se guardan en la base de datos (no en disco) porque el disco de Render se borra en cada despliegue.

## Arquitectura en 1 minuto

MVC de Laravel con una capa de **servicios** para la lógica de negocio:

```
Ruta → FormRequest (valida) → Controller (orquesta) → Service (lógica, en transacción) → Model → Vista Blade
```

- **Controllers**: reciben la petición, llaman al servicio y devuelven la vista o una redirección con mensaje. Sin lógica de negocio.
- **Services** (`app/Services`): un caso de uso por clase. `InventoryMovementService` es el **único** punto que modifica stock.
- **FormRequests** (`app/Http/Requests`): validación con nombres de campo en español.
- **Eventos**: `OilWasChanged` → `UpdateMachineLastMaintenance` descuenta el lubricante y actualiza la máquina dentro de la misma transacción.

**Regla de stock**: `stock_total` se guarda en la unidad del material (kg, L o ml) y cada movimiento mueve `cantidad × contenido por envase`. Las salidas validan existencias y bloquean la fila para que dos usuarios no descuadren el inventario.

Para agregar una funcionalidad siguiendo estos patrones, sigue la guía paso a paso en [docs/GUIA_DESARROLLO.md](docs/GUIA_DESARROLLO.md).

## Estructura del proyecto

```
app/
├── Events/ · Listeners/      Cambio de aceite → descuento automático del lubricante
├── Http/
│   ├── Controllers/          Orquestan cada módulo
│   ├── Middleware/           Idempotencia (doble clic), cabeceras de seguridad, cuentas activas
│   └── Requests/             Un FormRequest por formulario
├── Models/                   Eloquent + semáforos de mantenimiento
├── Observers/                Recalcula fechas al eliminar mantenimientos
├── Providers/                Permisos por rol (Gates), límite de intentos, paginación
└── Services/                 Lógica de negocio (kardex, catálogo, fotos, dashboard…)
database/
├── migrations/               Esquema (nunca editar una migración ya aplicada)
├── seeders/                  Administrador + planta de demostración
└── factories/                Datos para pruebas
docker/                       Nginx, Supervisor y entrypoint de Render
docs/                         Documentación técnica
lang/es/                      Mensajes de validación en español
resources/
├── css/app.css               Tokens de diseño y clases (.btn, .panel, .field-input, .badge…)
├── js/                       Alpine, gráfica del dashboard, compresión de fotos, idempotencia
└── views/
    ├── layouts/app           Plantilla base (menú lateral, encabezado, avisos)
    ├── components/           <x-page-header>, <x-search-box>, <x-filter-tabs>, <x-icon>…
    ├── vendor/pagination/    Paginación propia
    └── <módulo>/             Vistas de cada módulo y sus partials
routes/web.php                Rutas (todas tras login, salvo /login y /setup)
tests/
├── Unit/                     Modelos y servicios
└── Feature/                  Controladores, seguridad, validaciones, vistas, seeders
```

## Seguridad

- Acceso solo con sesión. El login bloquea tras 5 intentos fallidos por minuto y responde con un mensaje que no revela si el correo existe.
- Protección CSRF, salida escapada contra XSS y validación estricta de toda entrada.
- Cabeceras anti-clickjacking, `nosniff`, `Referrer-Policy`, `Permissions-Policy` y HSTS en producción.
- Llave de idempotencia por usuario: un doble clic no registra dos veces el mismo movimiento.
- Fotos re-codificadas en el servidor: se eliminan metadatos (GPS) y cualquier contenido que no sea imagen.
- Sin contraseñas fijas en el código y sin scripts de terceros.
- Roles con permisos verificados en cada ruta: superusuario, administrador y operario. Solo el superusuario gestiona cuentas.
- Trazabilidad: cada registro guarda quién lo creó y cada anulación quién la hizo.
- `composer audit` y `npm audit` sin vulnerabilidades conocidas.

Recomendaciones y checklist de producción en [docs/SEGURIDAD.md](docs/SEGURIDAD.md).

## Documentación

| Documento | Contenido |
|---|---|
| [ARQUITECTURA.md](docs/ARQUITECTURA.md) | Capas, módulos, base de datos y reglas de negocio |
| [GUIA_DESARROLLO.md](docs/GUIA_DESARROLLO.md) | Cómo agregar una funcionalidad paso a paso, con checklist |
| [SEGURIDAD.md](docs/SEGURIDAD.md) | Controles implementados, checklist de producción y riesgos pendientes |
| [DESPLIEGUE.md](docs/DESPLIEGUE.md) | Docker, Render, variables de entorno y migraciones |
| [AUDITORIA_UI.md](docs/AUDITORIA_UI.md) | Auditoría de las vistas y sistema de diseño (tokens y componentes) |
| [CAMBIOS.md](docs/CAMBIOS.md) | Registro de cambios por versión |
