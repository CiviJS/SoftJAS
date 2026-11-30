<?php

namespace App\Services;

use App\Models\RawMaterial;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

class RawMaterialService
{
    public function getAllMaterials(): Collection
    {
        return RawMaterial::with('typeMaterial')->orderBy('name')->get();
    }

    /**
     * Listado paginado para la vista de bodega.
     * Filtros: q (nombre/marca), tipo (type_material_id), estado = criticos | estables
     */
    public function getPaginated(array $filters = [], int $perPage = 12): LengthAwarePaginator
    {
        return $this->filteredQuery($filters)
            ->with('typeMaterial')
            // críticos primero, luego por nombre
            ->orderByRaw('CASE WHEN unidades <= min_alert_unidades THEN 0 ELSE 1 END')
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();
    }

    /** Totales del encabezado (respetan búsqueda y tipo, no el filtro de estado) */
    public function getSummary(array $filters = []): array
    {
        unset($filters['estado']);
        $base = $this->filteredQuery($filters);

        return [
            'total' => (clone $base)->count(),
            'criticos' => (clone $base)->whereColumn('unidades', '<=', 'min_alert_unidades')->count(),
        ];
    }

    private function filteredQuery(array $filters)
    {
        $query = RawMaterial::query();

        if (!empty($filters['q'])) {
            $term = '%' . $filters['q'] . '%';
            $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('brand', 'like', $term));
        }
        if (!empty($filters['tipo'])) {
            $query->where('type_material_id', (int) $filters['tipo']);
        }
        if (($filters['estado'] ?? null) === 'criticos') {
            $query->whereColumn('unidades', '<=', 'min_alert_unidades');
        } elseif (($filters['estado'] ?? null) === 'estables') {
            $query->whereColumn('unidades', '>', 'min_alert_unidades');
        }

        return $query;
    }

    /**
     * Materiales de una clasificación. Acepta el nombre o el slug del tipo y busca
     * por coincidencia parcial: "lubricantes" encuentra "Lubricantes y Químicos"
     * (slug lubricantes-y-quimicos) o "Lubricantes de Mantenimiento".
     */
    public function getMaterialsByType(string $type): Collection
    {
        $slug = Str::slug($type);

        return RawMaterial::with('typeMaterial')
            ->whereHas('typeMaterial', function ($query) use ($type, $slug) {
                $query->where('name', $type)
                    ->orWhere('slug', $slug)
                    ->orWhere('slug', 'like', $slug . '%');
            })
            ->orderBy('name')
            ->get();
    }

    public function findMaterialById(int $id): RawMaterial
    {
        return RawMaterial::findOrFail($id);
    }

    public function createMaterial(array $data): bool
    {
        return DB::transaction(function () use ($data) {
            RawMaterial::create([
                'type_material_id'   => $data['type_material_id'],
                'name'               => $data['name'],
                'brand'              => $data['brand'] ?? null,
                'volumen_unitario'   => $data['volumen_unitario'],
                'unit_type'          => $data['unit_type'],
                // El stock solo cambia mediante movimientos de inventario (kardex)
                'unidades'           => 0,
                'stock_total'        => 0.00,
                'min_alert_unidades' => $data['min_alert_unidades'] ?? 10,
            ]);

            return true;
        });
    }

    /**
     * Actualiza la ficha técnica. Si cambia el contenido por envase, el total neto
     * se recalcula sobre las unidades físicas existentes para que no quede desfasado.
     * Las unidades y el stock NUNCA se editan aquí (solo por movimientos).
     */
    public function updateMaterial(RawMaterial $material, array $data): bool
    {
        return DB::transaction(function () use ($material, $data) {
            unset($data['unidades'], $data['stock_total']);

            $material->fill($data);

            if ($material->isDirty('volumen_unitario')) {
                $material->stock_total = $material->unidades * $material->volumen_unitario;
            }

            return $material->save();
        });
    }

    public function deleteMaterial(RawMaterial $material): bool
    {
        return DB::transaction(fn () => (bool) $material->delete());
    }
}
