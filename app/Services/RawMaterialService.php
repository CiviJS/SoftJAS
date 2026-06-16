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

    public function registerEntry(array $data): InventoryMovement
    {
        return DB::transaction(function () use ($data) {
            $material = RawMaterial::findOrFail($data['raw_material_id']);

            $nuevasUnidades = $data['unidades'];
            $volumenIndividual = $material->volumen_unitario;
            $tipoUnidad = $material->unit_type;

            if ($tipoUnidad === 'ml') {
                $contenidoNetoEntrada = ($nuevasUnidades * $volumenIndividual) / 1000;
                // Estandarizamos el almacenamiento interno a litros (l) para evitar inconsistencias métricas
                $material->unit_type = 'l'; 
            } else {
                $contenidoNetoEntrada = $nuevasUnidades * $volumenIndividual;
            }

            // 1. Incrementos atómicos directos (Sin duplicación por save() fantasma)
            $material->increment('unidades', $nuevasUnidades);
            $material->increment('stock_total', $contenidoNetoEntrada);

            // 2. Persistir el cambio de unidad a 'l' únicamente si mutó de 'ml'
            if ($tipoUnidad === 'ml') {
                $material->save();
            }

            return InventoryMovement::create([
                'type' => 'entrada_mp',
                'raw_material_id' => $material->id,
                'product_id' => null,
                'quantity_kg' => $tipoUnidad === 'kg' ? $contenidoNetoEntrada : null,
                'quantity_bultos' => $nuevasUnidades, // Mapea las unidades/bultos físicos que entraron
                'destination_or_source' => $data['destination_or_source'],
                'responsible_user' => 'Operario Almacén',
                'notes' => $data['notes'] ?? null,
                'movement_date' => $data['movement_date'] ?? now()->format('Y-m-d'),
            ]);
        });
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