<?php

namespace App\Services;

use App\Models\RawMaterial;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Collection;

class RawMaterialService
{
    public function getAllMaterials(): Collection
    {
        return DB::transaction(fn() => 
            RawMaterial::with('typeMaterial')->orderBy('name')->get()
        );
    }

    public function getMaterialsByType(string $type): Collection
    {
        return DB::transaction(fn() => 
            RawMaterial::with('typeMaterial')->whereHas('typeMaterial', function ($query) use ($type) {
                $query->where('name', $type)
                      ->orWhere('slug', $type);
            })
            ->orderBy('name')
            ->get()
        );
    }

    public function findMaterialById(int $id): RawMaterial
    {
        return DB::transaction(fn() => 
            RawMaterial::findOrFail($id)
        );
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
                'unidades'           => 0,
                'stock_total'        => 0.00,
                'min_alert_unidades' => $data['min_alert_unidades'] ?? 10,
            ]);

            return true;
        });
    }

    public function updateMaterial(RawMaterial $material, array $data): bool
    {
        return DB::transaction(fn() => 
            $material->update($data)
        );
    }
}