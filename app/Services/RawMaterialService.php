<?php

namespace App\Services;

use App\Models\RawMaterial;
use App\Models\InventoryMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Collection;

class RawMaterialService
{
    public function getAllMaterials(): Collection
    {
        return RawMaterial::with('typeMaterial')->orderBy('name')->get();
    }
    public function getMaterialsByType(string $type): Collection
    {
        return RawMaterial::with('typeMaterial')->whereHas('typeMaterial', function ($query) use ($type) 
        {
            $query->where('name', $type)
                  ->orWhere('slug', $type);
        })
        ->orderBy('name')
        ->get();
    }

    public function findMaterial(int $id): RawMaterial
    {
        return RawMaterial::findOrFail($id);
    }

    public function createMaterial(array $data): bool
    {
        // El operador define la presentación; el stock inicial arranca en cero
        RawMaterial::create([
            'type_material_id' => $data['type_material_id'], 
            'name' => $data['name'],
            'brand' => $data['brand'] ?? null,
            'volumen_unitario' => $data['volumen_unitario'],
            'unit_type' => $data['unit_type'],
            'unidades' => 0,
            'stock_total' => 0.00,
            'min_alert_unidades' => $data['min_alert_unidades'] ?? 10,
        ]);

        return true;
    }

    public function updateMaterial(int $id, array $data): bool
    {
        $material = RawMaterial::findOrFail($id);

        return $material->update([
            'type_material_id' => $data['type_material_id'], // Permitir la reclasificación del insumo
            'name' => $data['name'],
            'brand' => $data['brand'] ?? null,
            'volumen_unitario' => $data['volumen_unitario'],
            'unit_type' => $data['unit_type'],
            'min_alert_unidades' => $data['min_alert_unidades'],
        ]);
    }
}