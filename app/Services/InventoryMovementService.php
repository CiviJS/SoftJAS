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
    public function getHistory(): Collection
    {
        return InventoryMovement::with(['rawMaterial', 'product'])
            ->orderBy('movement_date', 'desc')
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function registerMovement(array $data): InventoryMovement
    {
        return DB::transaction(function () use ($data) {
            $type = $data['type'];

            if ($type === 'entrada_mp') {
                $material = RawMaterial::findOrFail($data['raw_material_id']);
                $unidadesEntrada = $data['cantidad'];
                $volumenIndividual = $data['volumen_unitario'] ?? $material->volumen_unitario;
                
                if ($material->unit_type === 'ml' || ($data['unit_type'] ?? '') === 'ml') {
                    $netoOperado = ($unidadesEntrada * $volumenIndividual) / 1000;
                } else {
                    $netoOperado = $unidadesEntrada * $volumenIndividual;
                }

                $material->increment('unidades', $unidadesEntrada);
                $material->increment('stock_total', $netoOperado);
                $material->save();
            }

            elseif ($type === 'salida_mp') {
                $material = RawMaterial::findOrFail($data['raw_material_id']);
                $unidadesSalida = $data['cantidad'];

                if ($material->unidades < $unidadesSalida) {
                    throw new Exception("Stock insuficiente de empaques para {$material->name}. Disponibles: {$material->unidades} uds.");
                }

                $netoOperado = $unidadesSalida * $material->volumen_unitario;

                if ($material->stock_total < $netoOperado) {
                    throw new Exception("Masa/Volumen neto insuficiente para {$material->name}.");
                }

                $material->decrement('unidades', $unidadesSalida);
                $material->decrement('stock_total', $netoOperado);
                $material->save();
            }

            elseif ($type === 'salida_mantenimiento') {
                $material = RawMaterial::findOrFail($data['raw_material_id']);
                $unidadesCompletasAGastar = $data['cantidad'] ?? 1;
                $netoConsumido = $data['volumen_unitario'] ?? ($unidadesCompletasAGastar * $material->volumen_unitario);

                if ($material->stock_total < $netoConsumido) {
                    throw new Exception("Fluido insuficiente para el mantenimiento de {$material->name}. Disponible: {$material->stock_total}");
                }

                if ($material->unidades < $unidadesCompletasAGastar) {
                    throw new Exception("No hay suficientes envases físicos para descontar.");
                }

                $material->decrement('stock_total', $netoConsumido);
                $material->decrement('unidades', $unidadesCompletasAGastar);
                $material->save();
            }

            elseif ($type === 'entrada_pt') {
                $product = Product::findOrFail($data['product_id']);
                $product->increment('stock_bultos', $data['cantidad']);
            }

            elseif ($type === 'salida_pt') {
                $product = Product::findOrFail($data['product_id']);

                if ($product->stock_bultos < $data['cantidad']) {
                    throw new Exception("No hay suficiente stock en bultos para despachar {$product->name}. Disponible: {$product->stock_bultos} blt.");
                }

                $product->decrement('stock_bultos', $data['cantidad']);
            }

            return InventoryMovement::create([
                'type' => $type,
                'raw_material_id' => $data['raw_material_id'] ?? null,
                'product_id' => $data['product_id'] ?? null,
                'volumen_unitario' => $data['volumen_unitario'] ?? ($material->volumen_unitario ?? null),
                'cantidad' => $data['cantidad'] ?? 0,
                'destination_or_source' => $data['destination_or_source'],
                'responsible_user' => $data['responsible_user'] ?? 'Supervisor de Planta',
                'notes' => $data['notes'] ?? null,
                'movement_date' => $data['movement_date'] ?? now()->format('Y-m-d'),
                'is_annuled' => false,
            ]);
        });
    }

    public function annulMovement(int $id): InventoryMovement
    {
        return DB::transaction(function () use ($id) {
            $originalMovement = InventoryMovement::findOrFail($id);

            if ($originalMovement->is_annuled) {
                throw new Exception("Este movimiento ya fue anulado previamente.");
            }

            $inverseType = null;
            $destinationOrSource = "Anulación de Movimiento #" . $originalMovement->id;

            if ($originalMovement->type === 'entrada_mp') {
                $inverseType = 'salida_mp';
                $material = RawMaterial::findOrFail($originalMovement->raw_material_id);
                
                $unidadesRevertir = $originalMovement->cantidad;
                $netoRevertir = $unidadesRevertir * $originalMovement->volumen_unitario;

                if ($material->unidades < $unidadesRevertir || $material->stock_total < $netoRevertir) {
                    throw new Exception("No se puede anular. El inventario real de {$material->name} quedaría en negativo.");
                }

                $material->decrement('unidades', $unidadesRevertir);
                $material->decrement('stock_total', $netoRevertir);
                $material->save();
            } 
            
            elseif ($originalMovement->type === 'salida_mp') {
                $inverseType = 'entrada_mp';
                $material = RawMaterial::findOrFail($originalMovement->raw_material_id);
                
                $unidadesDevolver = $originalMovement->cantidad;
                $netoDevolver = $unidadesDevolver * $originalMovement->volumen_unitario;

                $material->increment('unidades', $unidadesDevolver);
                $material->increment('stock_total', $netoDevolver);
                $material->save();
            } 
            
            elseif ($originalMovement->type === 'salida_mantenimiento') {
                $inverseType = 'entrada_mp';
                $material = RawMaterial::findOrFail($originalMovement->raw_material_id);
                
                $netoADevolver = $originalMovement->cantidad > 0 
                    ? $originalMovement->cantidad * $originalMovement->volumen_unitario 
                    : $originalMovement->volumen_unitario;

                $material->increment('stock_total', $netoADevolver);
                
                if ($originalMovement->cantidad > 0) {
                    $material->increment('unidades', $originalMovement->cantidad);
                }
                
                $material->save();
            }
            
            elseif ($originalMovement->type === 'entrada_pt') {
                $inverseType = 'salida_pt';
                $product = Product::findOrFail($originalMovement->product_id);

                if ($product->stock_bultos < $originalMovement->cantidad) {
                    throw new Exception("No se puede anular. Ya se despacharon bultos de {$product->name}.");
                }
                $product->decrement('stock_bultos', $originalMovement->cantidad);
            } 
            
            elseif ($originalMovement->type === 'salida_pt') {
                $inverseType = 'entrada_pt';
                $product = Product::findOrFail($originalMovement->product_id);
                $product->increment('stock_bultos', $originalMovement->cantidad);
            }

            $originalMovement->update(['is_annuled' => true]);

            return InventoryMovement::create([
                'type' => $inverseType,
                'raw_material_id' => $originalMovement->raw_material_id,
                'product_id' => $originalMovement->product_id,
                'volumen_unitario' => $originalMovement->volumen_unitario,
                'cantidad' => $originalMovement->cantidad,
                'destination_or_source' => $destinationOrSource,
                'responsible_user' => 'Supervisor de Planta',
                'notes' => 'Contra-asentamiento automático por anulación del folio #' . $originalMovement->id,
                'movement_date' => now()->format('Y-m-d'),
                'is_annuled' => false,
            ]);
        });
    }
}