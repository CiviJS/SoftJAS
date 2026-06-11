<?php

namespace App\Services;

use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\InventoryMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Collection;
use Exception;

class InventoryMovementService
{
    /**
     * Obtener el historial completo de movimientos con sus relaciones cargadas.
     */
    public function getHistory(): Collection
    {
        return InventoryMovement::with(['rawMaterial', 'product'])
            ->orderBy('movement_date', 'desc')
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Registrar un movimiento general y alterar los stocks correspondientes de forma atómica.
     */
    public function registerMovement(array $data): InventoryMovement
    {
        return DB::transaction(function () use ($data) {
            
            // Caso A: Salida de Materia Prima para mezcla/extrusión
            if ($data['type'] === 'salida_mp') {
                $material = RawMaterial::findOrFail($data['raw_material_id']);
                
                if ($material->stock_kg < $data['quantity_kg']) {
                    throw new Exception("Stock insuficiente de {$material->name}. Disponible: {$material->stock_kg} kg.");
                }

                $material->decrement('stock_kg', $data['quantity_kg']);
                $material->decrement('stock_bultos', $data['quantity_bultos']);
            } 
            
            // Caso B: Entrada de Producto Terminado (Producción)
            elseif ($data['type'] === 'entrada_pt') {
                $product = Product::findOrFail($data['product_id']);
                $product->increment('stock_bultos', $data['quantity_bultos']);
            } 
            
            // Caso C: Salida de Producto Terminado (Despacho / Venta)
            elseif ($data['type'] === 'salida_pt') {
                $product = Product::findOrFail($data['product_id']);
                
                if ($product->stock_bultos < $data['quantity_bultos']) {
                    throw new Exception("No hay suficiente stock en bultos para despachar {$product->name}.");
                }

                $product->decrement('stock_bultos', $data['quantity_bultos']);
            }

            // Guardar el registro en la base de datos
            return InventoryMovement::create([
                'type' => $data['type'],
                'raw_material_id' => $data['raw_material_id'] ?? null,
                'product_id' => $data['product_id'] ?? null,
                'quantity_kg' => $data['quantity_kg'] ?? null,
                'quantity_bultos' => $data['quantity_bultos'],
                'destination_or_source' => $data['destination_or_source'],
                'responsible_user' => 'Supervisor de Planta',
                'notes' => $data['notes'] ?? null,
                'movement_date' => $data['movement_date'] ?? now()->format('Y-m-d'),
            ]);
        });
    }

    /**
     * Anular contablemente un movimiento usando la columna is_annuled.
     */
    public function annulMovement(int $id): InventoryMovement
    {
        return DB::transaction(function () use ($id) {
            // 1. Encontrar el movimiento original
            $originalMovement = InventoryMovement::findOrFail($id);

            // Validar si ya está anulado mediante la columna booleana
            if ($originalMovement->is_annuled) {
                throw new \Exception("Este movimiento ya fue anulado previamente.");
            }

            // 2. Determinar la operación matemática inversa
            $inverseType = null;
            $destinationOrSource = "Anulación de Movimiento #" . $originalMovement->id;

            if ($originalMovement->type === 'entrada_mp') {
                $inverseType = 'salida_mp';
                $material = RawMaterial::findOrFail($originalMovement->raw_material_id);
                
                if ($material->stock_kg < $originalMovement->quantity_kg) {
                    throw new \Exception("No se puede anular. El stock actual de {$material->name} quedaría en negativo.");
                }
                $material->decrement('stock_kg', $originalMovement->quantity_kg);
                $material->decrement('stock_bultos', $originalMovement->quantity_bultos);

            } elseif ($originalMovement->type === 'salida_mp') {
                $inverseType = 'entrada_mp';
                $material = RawMaterial::findOrFail($originalMovement->raw_material_id);
                $material->increment('stock_kg', $originalMovement->quantity_kg);
                $material->increment('stock_bultos', $originalMovement->quantity_bultos);

            } elseif ($originalMovement->type === 'entrada_pt') {
                $inverseType = 'salida_pt';
                $product = Product::findOrFail($originalMovement->product_id);
                
                if ($product->stock_bultos < $originalMovement->quantity_bultos) {
                    throw new \Exception("No se puede anular. No hay suficientes bultos en el stock de {$product->name}.");
                }
                $product->decrement('stock_bultos', $originalMovement->quantity_bultos);

            } elseif ($originalMovement->type === 'salida_pt') {
                $inverseType = 'entrada_pt';
                $product = Product::findOrFail($originalMovement->product_id);
                $product->increment('stock_bultos', $originalMovement->quantity_bultos);
            }

            // 3. Actualizar el estado del movimiento original a anulado
            $originalMovement->update([
                'is_annuled' => true
            ]);

            // 4. Crear el nuevo registro de contra-asentamiento histórico
            return InventoryMovement::create([
                'type' => $inverseType,
                'raw_material_id' => $originalMovement->raw_material_id,
                'product_id' => $originalMovement->product_id,
                'quantity_kg' => $originalMovement->quantity_kg,
                'quantity_bultos' => $originalMovement->quantity_bultos,
                'destination_or_source' => $destinationOrSource,
                'responsible_user' => 'Supervisor de Planta',
                'notes' => 'Contra-asentamiento automático por anulación de la operación #' . $originalMovement->id,
                'movement_date' => now()->format('Y-m-d'),
                'is_annuled' => false,
            ]);
        });
    }
}