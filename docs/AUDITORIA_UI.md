# Auditoría de vistas (skill *impeccable* v4.12)

Superficie auditada: las 17 vistas Blade (layout, login, dashboard y los 6 módulos). Modo de diseño: **Operate** (herramienta interna de planta: prima la lectura rápida, la consistencia y que funcione con teclado y en móvil; la marca vive en los detalles).

Método: lectura de código de cada vista, detector de la skill (`impeccable detect`) sobre fuentes y HTML renderizado, y capturas a 1440×900 y 390×844 con datos de demostración.

## Puntaje

| # | Dimensión | Antes | Después | Hallazgo principal (antes) |
|---|---|---|---|---|
| 1 | Accesibilidad | 1 | 3 | Texto secundario `slate-400` (2,6:1) y etiquetas a 9–10 px; botones de solo icono sin nombre; foco invisible |
| 2 | Rendimiento | 1 | 3 | Tailwind compilado **en el navegador** desde CDN además del build de Vite; Alpine `3.x.x` flotante desde unpkg; Google Fonts bloqueante |
| 3 | Theming | 1 | 3 | Colores sueltos en cada vista, 3 estilos distintos de botón primario, sin tokens |
| 4 | Responsive | 1 | 3 | Barra lateral abierta en móvil con `pl-64`: el contenido quedaba en ~120 px |
| 5 | Integridad | 2 | 3 | Indicadores decorativos falsos ("Operativo", "TERMINAL ID"), barras laterales en cajas, errores duplicados |
| | **Total** | **6/20 (pobre)** | **15/20 (bueno)** | |

Detector: 4 hallazgos en el código antes (`overused-font` ×2, `side-tab` ×2) → 0 después.

## Hallazgos y resolución

### P0 — bloqueantes

| Hallazgo | Ubicación | Resolución |
|---|---|---|
| En móvil la barra lateral quedaba abierta y empujaba el contenido 256 px | `layouts/app` | Barra *off-canvas* con fondo oscuro bajo 1024 px; fija en escritorio; `Esc` la cierra; `inert` cuando está oculta |
| El login quedaba invisible si Alpine no cargaba (`x-show` con fade de entrada) | `auth/login` | Formulario visible sin JS |
| Panel de cambio de aceite con `hidden` y `grid` a la vez (conflicto de `display`) | `maintenances/create` | `x-show` + campos `disabled` cuando no aplica |
| Los lubricantes nunca aparecían (buscaba el tipo "lubricantes & aceites", inexistente) | `maintenances/create` | Búsqueda por slug `lubricantes*`, con estado vacío que explica cómo crearlos |
| "Anular" aparecía también en movimientos ya anulados (`is_annuled` no existe) | `inventory_movements/index` | `trashed()`: tachado + fecha de anulación |

### P1 — mayores

| Hallazgo | Resolución |
|---|---|
| Contraste insuficiente en metadatos (`slate-400` sobre blanco, `slate-600` sobre `slate-900`) | Mínimo `slate-500/600` en claro y `slate-400` en el menú; tamaños mínimos de 12 px |
| Sin foco visible (`focus:outline-none` en todo) | Anillo `:focus-visible` global del color de marca; radios personalizados con `peer-focus-visible` |
| Labels sin `for` y campos sin errores asociados | `label for` en todos los campos, `aria-invalid` + `aria-describedby` + `<x-field-error>` |
| Botones de solo icono sin nombre accesible | `aria-label` con el nombre del registro |
| `animate-pulse` infinito en badges de vencimiento y puntos de estado | Eliminado; `prefers-reduced-motion` respetado |
| CSS/JS por CDN (incluye compilador de Tailwind en el navegador) | Todo por Vite; Alpine por npm; fuente autoalojada con `@fonts` |
| Select de estado que enviaba el formulario al cambiar (WCAG 3.2.2) | Botón explícito "Aplicar" |
| Formulario de ingreso mostraba "Contenido por envase" editable pero el servidor lo ignoraba | Se muestra como dato de la ficha y aparece una vista previa del total neto |
| KPI "Materia prima total (KG)" sumaba kg + litros + ml | Totales separados por unidad |

### P2 — menores

- Encabezados de página que se desbordaban en móvil → `<x-page-header>` con acciones que bajan de línea.
- Celda "slug" con `inline-block` dentro de la tabla (rompía la fila) → slug bajo el nombre.
- Errores mostrados dos veces (layout + vista) → solo el layout, con resumen "Revisa los N campos marcados".
- Calibración/Otro pintados del mismo rojo que Correctivo → insignias por tipo.
- `confirm()` en línea → `data-confirm`, mensajes que nombran el registro afectado.
- Edición de máquina recibía la hoja de vida pero no la mostraba → sección "Hoja de vida" paginada.
- Acciones destructivas mezcladas con la principal → "zona de peligro" separada en las ediciones.

### P3 — pulido

- Selección de texto, cursor y `accent-color` con el color de marca; cifras con `tabular-nums`.
- Estados vacíos que enseñan el siguiente paso y enlazan la acción.
- Botones deshabilitados mientras se envía el formulario.

## Pendiente (siguiente pasada)

- `/impeccable critique` del dashboard en móvil: los cuatro KPI ocupan mucha altura en una sola columna; evaluar 2 columnas compactas.
- Búsqueda y filtros en los listados de materia prima, máquinas y kardex (hoy solo paginación en kardex y mantenimientos).
- Tablas densas opcionales en escritorio para máquinas y kardex (las tarjetas son la vista principal desde la v1.2).
- Modo oscuro: no se implementó (la planta usa la herramienta en oficina con luz de día). Los tokens ya permiten agregarlo.

---

## Sistema de diseño

### Tokens (`resources/css/app.css`, bloque `@theme`)

| Token | Uso | Base |
|---|---|---|
| `brand-*` | Acción primaria, selección, foco, enlaces | indigo |
| `ok-*` | Activa, estable, entradas de inventario | emerald |
| `warn-*` | Próximo a vencer, en mantenimiento, salidas | amber |
| `danger-*` | Vencido, crítico, inactiva, destructivo | rose |
| `info-*` | Preventivo, consumo en mantenimiento | sky |
| `font-sans` | Todo el texto (Instrument Sans autoalojada) | |
| `font-mono` / `.font-data` | Solo medidas, especificaciones y cifras | monoespaciada del sistema |

Cambiar el acento de toda la aplicación = cambiar las variables `--color-brand-*`.

### Componentes

| Clase / componente | Para qué |
|---|---|
| `.btn` + `.btn-primary` / `.btn-secondary` / `.btn-ghost` / `.btn-danger`, `.btn-sm`, `.btn-icon` | Botones (alto mínimo 40 px) |
| `.panel`, `.panel-header`, `.panel-title`, `.panel-body` | Contenedores |
| `.field-label`, `.field-input`, `.field-hint`, `.field-error`, `.field-suffix`, `.field-required`, `.field-optional` | Formularios |
| `.form-actions` | Fila Cancelar / Guardar |
| `.choice` (con `peer-checked:*`) | Radios en forma de tarjeta |
| `.badge` + `-ok` / `-warn` / `-danger` / `-info` / `-brand` / `-neutral`, `.dot` | Estados |
| `.data-list` (`<dl>`) | Pares clave/valor en tarjetas |
| `.alert-success` / `.alert-error` | Avisos (los pinta el layout) |
| `.empty-state` | Listados vacíos |
| `<x-page-header title subtitle>` | Encabezado de página con acciones en el slot |
| `<x-back-link :href>` | Botón Volver |
| `<x-field-error name>` | Error de un campo, enlazable con `aria-describedby="{name}-error"` |
| `maintenances.partials.type-badge`, `machines.partials.due-badge` | Insignias de tipo de tarea y de vencimiento |

### Cómo volver a auditar

Con la herramienta [impeccable](https://github.com/pbakaus/impeccable) instalada, el detector revisa todas las vistas:

```
impeccable detect resources/views
```
