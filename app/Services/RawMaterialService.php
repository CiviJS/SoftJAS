<?php

namespace App\Services;

use App\Models\RawMaterial;
use App\Models\InventoryMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Collection;

class RawMaterialService
{
    /**
     * Obtener todas las materias primas para el listado de stock.
     */
    public function getAllMaterials(): Collection
    {
        return RawMaterial::orderBy('name')->get();
    }

    /**
     * Buscar una materia prima específica por ID.
     */
    public function findMaterial(int $id): RawMaterial
    {
        return RawMaterial::findOrFail($id);
    }

    /**
     * Registrar la entrada de nueva materia prima a bodega (Incrementar Stock).
     */
    public function createMaterial(array $data): bool
    {
        
    RawMaterial::create([
            'name' => $data['name'],
            'brand' => $data['brand'],
            'stock_kg' => 0,
            'stock_bultos' => 0,
            'min_alert_bultos' => $data['min_alert_bultos'],
        ]);
    return true;
    }
    public function registerEntry(array $data): InventoryMovement
    {
        // Operación atómica: O se hace completa o se revierte todo en Postgres
        return DB::transaction(function () use ($data) {
            $material = RawMaterial::findOrFail($data['raw_material_id']);

            // 1. Incrementar el stock acumulado de la materia prima
            $material->increment('stock_kg', $data['quantity_kg']);
            $material->increment('stock_bultos', $data['quantity_bultos']);

            // 2. Crear el registro histórico del movimiento
            return InventoryMovement::create([
                'type' => 'entrada_mp', // enum de tu migración
                'raw_material_id' => $material->id,
                'product_id' => null,
                'quantity_kg' => $data['quantity_kg'],
                'quantity_bultos' => $data['quantity_bultos'],
                'destination_or_source' => $data['destination_or_source'],
                'responsible_user' => 'Operario Almacén', // O el usuario que definas
                'notes' => $data['notes'] ?? null,
                'movement_date' => $data['movement_date'],
            ]);
        });
    }

    /**
     * Actualizar los parámetros básicos de configuración (Edición).
     */
    public function updateMaterial(int $id, array $data): bool
    {
        $material = RawMaterial::findOrFail($id);
        return $material->update([
            'name' => $data['name'],
            'brand' => $data['brand'] ?? null,
            'min_alert_bultos' => $data['min_alert_bultos'],
        ]);
    }
}