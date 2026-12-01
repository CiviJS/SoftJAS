# Guía de desarrollo

POLYMERS JAS está pensado para crecer por módulos. Para que todo siga siendo coherente, una funcionalidad nueva se construye **siempre en este orden**:

```
migración → modelo → servicio → FormRequest → controller → ruta → vista → prueba
```

El ejemplo de abajo agrega un módulo hipotético de **Proveedores**.

## 1. Migración

```bash
php artisan make:migration create_suppliers_table
```

- Nombres de tabla en inglés y plural; columnas en `snake_case`.
- `softDeletes()` en todo lo que tenga historial: nunca borrar físicamente datos referenciados por el kardex o por hojas de vida.
- Llaves foráneas con `constrained()->restrictOnDelete()` salvo en tablas pivote.
- Una columna nueva sobre una tabla existente va en **una migración nueva** (`add_x_to_y_table`). Nunca edites una migración que ya corrió en producción.

## 2. Modelo

```bash
php artisan make:model Supplier
```

- `$fillable` explícito (nunca `$guarded = []`).
- `$casts` para fechas, decimales y enteros.
- Constantes para listas cerradas (ej. `Machine::STATUSES`) y úsalas en validación y vistas.
- Accesores para estados derivados (ej. `getMaintenanceStatusAttribute`).

## 3. Servicio

Archivo en `app/Services/SupplierService.php`, namespace `App\Services`.

```php
class SupplierService
{
    public function getAll(): Collection { return Supplier::orderBy('name')->get(); }

    public function create(array $data): Supplier
    {
        return DB::transaction(fn () => Supplier::create($data));
    }
}
```

- Un servicio = un caso de uso. Toda la lógica de negocio vive aquí.
- Escrituras dentro de `DB::transaction`. Si hay riesgo de concurrencia sobre un saldo, usa `lockForUpdate()`.
- Para un error de negocio lanza `Exception` con un mensaje para el usuario, en español.
- **Stock**: jamás uses `increment`/`decrement` fuera de `InventoryMovementService::registerMovement()`. Todo cambio de existencias debe dejar rastro en el kardex.

## 4. FormRequest

```bash
php artisan make:request Supplier/SupplierRequest
```

- `authorize()` devuelve `true` (la autenticación la da el middleware `auth`; ver roles en [SEGURIDAD.md](SEGURIDAD.md)).
- Toda entrada con `max:` y tipo. Las fechas de hechos ocurridos llevan `before_or_equal:today`.
- `exists` con `->whereNull('deleted_at')` para no aceptar registros desactivados.
- `unique` en edición con `->ignore($this->route('param'))`. En rutas `Route::resource` el parámetro va en snake_case (`type_material`).
- Método `attributes()` con los nombres en español que verá el usuario.

## 5. Controller

```bash
php artisan make:controller SupplierController
```

```php
public function __construct(protected SupplierService $supplierService) {}

public function store(SupplierRequest $request): RedirectResponse
{
    try {
        $this->supplierService->create($request->validated());
    } catch (\Exception $e) {
        return back()->withInput()->withErrors(['error' => $e->getMessage()]);
    }

    return redirect()->route('suppliers.index')->with('success', 'Proveedor registrado.');
}
```

- El controller **orquesta**: nada de lógica de negocio ni consultas complejas.
- Inyección de servicios por constructor (facilita las pruebas).
- Route Model Binding: el nombre de la variable debe coincidir con el parámetro de la ruta (`{material}` → `RawMaterial $material`).
- Mensajes: `with('success', …)` para éxito, `with('error', …)` o `withErrors(['error' => …])` para fallos. **Nunca** `with('errors', …)`: esa llave pertenece a la validación.

## 6. Ruta

En `routes/web.php`, dentro del grupo `['auth', 'idempotent']`. Nombres `modulo.accion`. Rutas que operan sobre registros en papelera llevan `->withTrashed()`.

## 7. Vista

Carpeta propia en `resources/views/suppliers/` y `@extends('layouts.app')`.

```blade
@extends('layouts.app')
@section('title', 'Proveedores')
@section('header', 'Compras')

@section('content')
    <x-page-header title="Proveedores" subtitle="Quién nos vende cada insumo.">
        <a href="{{ route('suppliers.create') }}" class="btn btn-primary">Nuevo proveedor</a>
    </x-page-header>

    <form method="POST" action="{{ route('suppliers.store') }}" class="panel">
        @csrf
        <div class="panel-body">
            <div>
                <label for="name" class="field-label">Nombre <span class="field-required" aria-hidden="true">*</span></label>
                <input id="name" name="name" required maxlength="255" value="{{ old('name') }}" class="field-input"
                    @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                <x-field-error name="name" />
            </div>
            <div class="form-actions">
                <a href="{{ route('suppliers.index') }}" class="btn btn-ghost">Cancelar</a>
                <button type="submit" class="btn btn-primary">Guardar</button>
            </div>
        </div>
    </form>
@endsection
```

Reglas de vistas:

- Usa las clases del sistema (`.btn-*`, `.panel`, `.field-*`, `.badge-*`) y los tokens (`brand`, `ok`, `warn`, `danger`, `info`) en lugar de colores sueltos. Catálogo completo en [AUDITORIA_UI.md](AUDITORIA_UI.md#sistema-de-diseño).
- Cada `input` con `<label for>`; errores con `<x-field-error>` y `aria-invalid`.
- Botones de solo icono con `aria-label`.
- Acciones destructivas: `<form data-confirm="¿…?">`, separadas de la acción principal.
- Texto secundario en `text-slate-600` (o `500` como mínimo) sobre blanco: `text-slate-400` no cumple el contraste.
- Imprime siempre con `{{ }}` (escapa HTML). `{!! !!}` solo con contenido generado por el sistema, nunca por el usuario.
- Interactividad con Alpine (`x-data`) en la propia vista; nada de `<script>` desde CDNs.
- Los errores generales se muestran solos en el layout: no repitas el bloque de errores en la vista.
- Estados vacíos que expliquen qué hacer y enlacen la acción.

## 8. Prueba

```bash
php artisan make:test SupplierControllerTest
```

Cubre como mínimo: la vista carga, guardar persiste, la validación rechaza lo inválido y cada regla de negocio (sobre todo las que tocan stock). Ejecuta `php artisan test` antes de cada commit.

## 9. Checklist antes de abrir un PR

- [ ] `php artisan test` en verde
- [ ] `npm run build` sin errores
- [ ] Migraciones nuevas reversibles (`down()`) y sin editar las antiguas
- [ ] Sin `dd()`, `dump()` ni `console.log` olvidados
- [ ] Textos al usuario en español; errores que digan qué pasó y cómo resolverlo
- [ ] Vista probada a 390 px de ancho (móvil) y con teclado (Tab muestra el foco)
- [ ] Si tocaste stock: pasa por `InventoryMovementService` y tiene prueba
