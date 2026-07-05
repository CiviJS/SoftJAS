<?php

namespace App\Services;

use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\InventoryMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;
use Exception;

class InventoryMovementService
{
    public function getHistory(int $perPage = 10): LengthAwarePaginator
    {
        return InventoryMovement::withTrashed()->with(['movable'])
            ->orderBy('movement_date', 'desc')
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);
    }

public function registerMovement(array $data): InventoryMovement
{
    return DB::transaction(function () use ($data) {
       
        $type = $data['type'];
        $model = null; 
        Log::info("Registrando movimiento de inventario: tipo={$type}, data=" . json_encode($data));

        if (in_array($type, ['entrada_mp', 'salida_mp', 'salida_mantenimiento'])) {
            
            $model = RawMaterial::findOrFail($data['id']);
            
            if ($type === 'entrada_mp') {
                $unidades = $data['quantity'];
                $volumenIndividual = $model->volumen_unitario;
                $neto = ($model->unit_type === 'ml' || ($data['unit_type'] ?? '') === 'ml') 
                        ? ($unidades * $volumenIndividual) / 1000 
                        : ($unidades * $volumenIndividual);
                $model->increment('unidades', $unidades);
                $model->increment('stock_total', $neto);
            } else {
                $unidades = $data['quantity'] ?? 0;
                $neto = $data['volumen_unitario'] ?? ($unidades * $model->volumen_unitario);

                if ($model->unidades < $unidades || $model->stock_total < $neto) {
                    throw new Exception("Stock insuficiente para {$model->name}.");
                }
                $model->decrement('unidades', $unidades);
                $model->decrement('stock_total', $neto);
            }
        } elseif (in_array($type, ['entrada_pt', 'salida_pt'])) {
            $model = Product::findOrFail($data['id']);
            
            if ($type === 'entrada_pt') {
                $model->increment('stock_bultos', $data['quantity']);
            } else {
                if ($model->stock_bultos < $data['quantity']) {
                    throw new Exception("Stock insuficiente de {$model->name}.");
                }
                Log::info("movimiento consumo de producto de materia prima: {$model->name} se va consumir {$data['quantity']}");
                $model->decrement('stock_bultos', $data['quantity']);
            }
        }

    
        return $model->movements()->create([
            'type' => $type,
            'movable_type' => get_class($model),
            'cantidad' => $data['quantity'] ?? 0,
            'volumen_unitario' => $data['volumen_unitario'] ?? ($model->volumen_unitario ?? 0),
            'destination_or_source' => $data['destination_or_source'],
            'responsible_user' => $data['responsible_user'] ?? 'Supervisor de Planta',
            'notes' => $data['notes'] ?? null,
            'movement_date' => $data['movement_date'] ?? now()->format('Y-m-d'),
        ]);
    });
}

    public function annulMovement(int $id): bool
    {
        DB::transaction(function () use ($id) {
            $originalMovement = InventoryMovement::find($id);
            if (!$originalMovement || !$originalMovement->getStatus()) {
                throw new Exception("Este movimiento ya fue anulado previamente.");
            }


            if ($originalMovement->type === 'entrada_mp') {
                $inverseType = 'salida_mp';
                $material = RawMaterial::findOrFail($originalMovement->movable_id);
                $unidadesRevertir = $originalMovement->cantidad;

                $netoRevertir = $unidadesRevertir * $originalMovement->volumen_unitario;

                if ($material->unidades < $unidadesRevertir || $material->stock_total < $netoRevertir) {
                    throw new Exception("No se puede anular. El inventario real de {$material->name} quedaría en negativo.");
                }
                $material->decrement('unidades', $unidadesRevertir);
                $material->decrement('stock_total', $netoRevertir);
                $material->save();
            } elseif ($originalMovement->type === 'salida_mp') {
                $inverseType = 'entrada_mp';
                $material = RawMaterial::findOrFail($originalMovement->movable_id);

                $unidadesDevolver = $originalMovement->cantidad;
                $netoDevolver = $unidadesDevolver * $originalMovement->volumen_unitario;

                $material->increment('unidades', $unidadesDevolver);
                $material->increment('stock_total', $netoDevolver);
                $material->save();

            } elseif ($originalMovement->type === 'salida_mantenimiento') {
                $inverseType = 'entrada_mp';
                $material = RawMaterial::findOrFail($originalMovement->movable_id);

                $netoADevolver = $originalMovement->cantidad > 0
                    ? $originalMovement->cantidad * $originalMovement->volumen_unitario
                    : $originalMovement->volumen_unitario;

                $material->increment('stock_total', $netoADevolver);

                if ($originalMovement->cantidad > 0) {
                    $material->increment('unidades', $originalMovement->cantidad);
                }

                $material->save();
                Log::info("Movimiento anulado: tipo={$inverseType}, material={$material->name}");

            } elseif ($originalMovement->type === 'entrada_pt') {
                $inverseType = 'salida_pt';

                $product = Product::findOrFail($originalMovement->movable_id);

                if ($product->stock_bultos < $originalMovement->cantidad) {
                    throw new Exception("No se puede anular. Ya se despacharon bultos de {$product->name}.");
                }
                $product->decrement('stock_bultos', $originalMovement->cantidad);
            } elseif ($originalMovement->type === 'salida_pt') {
                $inverseType = 'entrada_pt';
                $product = Product::findOrFail($originalMovement->movable_id);
                $product->increment('stock_bultos', $originalMovement->cantidad);
            }
            $originalMovement->delete();
            return true;
        });
        return true;
    }
}