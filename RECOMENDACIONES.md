### POLYMERS JAS — recomendaciones de desarrollo

Este archivo se movió y amplió en la carpeta `docs/`:

- **Cómo agregar funcionalidades** (migración → modelo → service → FormRequest → controller → vista → prueba): [docs/GUIA_DESARROLLO.md](docs/GUIA_DESARROLLO.md)
- **Explicación de la base de datos, relaciones y reglas de negocio** (stock, kardex, eventos del cambio de aceite): [docs/ARQUITECTURA.md](docs/ARQUITECTURA.md)
- **Seguridad**: [docs/SEGURIDAD.md](docs/SEGURIDAD.md)

Las ideas originales se mantienen:

- El controller orquesta, nada de lógica de negocio; los servicios se inyectan por constructor.
- Los servicios viven en `app/Services`, uno por caso de uso, sin depender de otros controllers.
- Cada vista tiene su carpeta en `resources/views` y extiende `layouts/app`.
- Eventos y listeners (`app/Events`, `app/Listeners`) para el cambio de aceite, pensando en escalar.
- Los FormRequest ya están implementados en todos los módulos (`app/Http/Requests`).
