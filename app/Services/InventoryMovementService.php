<?php

namespace App\Services;

use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\InventoryMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;
use Exception;

/**
 * Kardex de inventario. ÚNICO punto del sistema que modifica stock.
 *
 * Convención de unidades (materia prima):
 *  - unidades       = envases físicos (bultos, canecas, botes).
 *  - stock_total    = contenido neto en la MISMA unidad del material (kg, l o ml).
 *  - neto movido    = cantidad * volumen_unitario (sin conversiones), salvo en un movimiento
 *                    por peso (`net_quantity`: ingreso, consumo o desecho): ahí el neto es el peso
 *                    exacto declarado y los bultos son los informados o, si no se conocen, el
 *                    equivalente redondeado (en salidas, nunca más de los que hay en bodega).
 *  - Cada movimiento de materia prima guarda su neto en `neto`; la anulación revierte ese valor.
 * Producto terminado: stock_bultos.
 *
 * Todas las operaciones bloquean la fila (lockForUpdate) dentro de una transacción
 * para que dos movimientos simultáneos no lean el mismo stock y lo dejen inconsistente.
 */
class InventoryMovementService
{
    public const RAW_MATERIAL_TYPES = ['entrada_mp', 'salida_mp', 'salida_mantenimiento', 'desecho_mp'];
    public const PRODUCT_TYPES = ['entrada_pt', 'salida_pt'];

    /** Movimientos de materia prima que se pueden declarar por peso total */
    public const WEIGHT_TYPES = ['entrada_mp', 'salida_mp', 'desecho_mp'];

    /**
     * Historial filtrable del kardex.
     *
     * Filtros (todos opcionales):
     *  - grupo:  entradas | salidas | desechos | anulados
     *  - q:      texto en el nombre del material / producto, origen-destino o responsable
     *  - desde, hasta: rango de fechas (Y-m-d)
     *  - material / producto: id para ver el kardex de un solo ítem
     */
    public function getHistory(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return $this->filteredQuery($filters)
            ->with(['movable', 'creator', 'annuller'])
            ->orderBy('movement_date', 'desc')
            ->orderBy('id', 'desc')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Conteo por grupo con los mismos filtros (excepto el de grupo): alimenta las pestañas.
     */
    public function getGroupCounts(array $filters = []): array
    {
        unset($filters['grupo']);

        $active = $this->filteredQuery($filters)
            ->select('type', DB::raw('COUNT(*) as total'))
            ->groupBy('type')
            ->pluck('total', 'type');

        $counts = ['todos' => (int) $active->sum()];
        foreach (InventoryMovement::GROUPS as $group => $types) {
            $counts[$group] = (int) $active->only($types)->sum();
        }
        $counts['anulados'] = $this->filteredQuery($filters + ['grupo' => 'anulados'])->count();

        return $counts;
    }

    private function filteredQuery(array $filters)
    {
        $group = $filters['grupo'] ?? null;

        $query = $group === 'anulados'
            ? InventoryMovement::onlyTrashed()
            : InventoryMovement::query();

        if ($group && isset(InventoryMovement::GROUPS[$group])) {
            $query->whereIn('type', InventoryMovement::GROUPS[$group]);
        }

        if (!empty($filters['desde'])) {
            $query->where('movement_date', '>=', $filters['desde']);
        }
        if (!empty($filters['hasta'])) {
            $query->where('movement_date', '<=', $filters['hasta']);
        }
        if (!empty($filters['material'])) {
            $query->forItem(RawMaterial::class, (int) $filters['material']);
        }
        if (!empty($filters['producto'])) {
            $query->forItem(Product::class, (int) $filters['producto']);
        }

        if (!empty($filters['q'])) {
            $term = '%' . str_replace(['%', '_'], ['\%', '\_'], $filters['q']) . '%';
            $query->where(function ($q) use ($term) {
                $q->where('destination_or_source', 'like', $term)
                    ->orWhere('responsible_user', 'like', $term)
                    ->orWhereHasMorph('movable', [RawMaterial::class, Product::class], function ($m) use ($term) {
                        $m->withTrashed()->where('name', 'like', $term);
                    });
            });
        }

        return $query;
    }

    public function registerMovement(array $data): InventoryMovement
    {
        return DB::transaction(function () use ($data) {
            $type = $data['type'];
            $quantity = (int) ($data['quantity'] ?? 0);
            $netQuantity = isset($data['net_quantity']) ? round((float) $data['net_quantity'], 2) : null;

            if ($netQuantity !== null && !in_array($type, self::WEIGHT_TYPES, true)) {
                throw new Exception('Este tipo de movimiento no se puede registrar por peso.');
            }
            if ($netQuantity !== null ? $netQuantity <= 0 : $quantity < 1) {
                throw new Exception('La cantidad del movimiento debe ser mayor a cero.');
            }

            Log::info('Registrando movimiento de inventario', ['type' => $type, 'id' => $data['id'] ?? null, 'quantity' => $quantity]);

            if (in_array($type, self::RAW_MATERIAL_TYPES, true)) {
                $model = RawMaterial::lockForUpdate()->findOrFail($data['id']);

                if ($netQuantity !== null) {
                    // Por peso: el neto es exacto; si no dijeron cuántos bultos, se estiman
                    $neto = $netQuantity;

                    if ($type !== 'entrada_mp' && (float) $model->stock_total + 0.005 < $neto) {
                        $unit = ['kg' => 'kg', 'l' => 'L', 'ml' => 'ml'][$model->unit_type] ?? $model->unit_type;
                        $available = rtrim(rtrim(number_format((float) $model->stock_total, 2, ',', '.'), '0'), ',');
                        throw new Exception("Stock insuficiente para {$model->name}. Disponible: {$available} {$unit}.");
                    }

                    if ($quantity < 1) {
                        $volumen = (float) $model->volumen_unitario;
                        $quantity = $volumen > 0 ? (int) round($neto / $volumen) : 0;
                        if ($type !== 'entrada_mp') {
                            // Un bulto abierto sigue en bodega: nunca se estiman más bultos de los que hay
                            $quantity = min($quantity, (int) $model->unidades);
                        }
                    }
                } else {
                    $neto = $quantity * (float) $model->volumen_unitario;
                }

                if ($type === 'entrada_mp') {
                    $model->unidades += $quantity;
                    $model->stock_total = (float) $model->stock_total + $neto;
                    $model->save();
                } else {
                    if ($model->unidades < $quantity) {
                        throw new Exception("Stock insuficiente para {$model->name}. Disponible: {$model->unidades} unidades.");
                    }
                    $model->decrement('unidades', $quantity);
                    // max(0) evita negativos por redondeos de decimales
                    $model->stock_total = max(0, (float) $model->stock_total - $neto);
                    $model->save();
                }
            } elseif (in_array($type, self::PRODUCT_TYPES, true)) {
                $model = Product::lockForUpdate()->findOrFail($data['id']);

                if ($type === 'entrada_pt') {
                    $model->increment('stock_bultos', $quantity);
                } else {
                    if ($model->stock_bultos < $quantity) {
                        throw new Exception("Stock insuficiente de {$model->name}. Disponible: {$model->stock_bultos} bultos.");
                    }
                    $model->decrement('stock_bultos', $quantity);
                }
            } else {
                throw new Exception("Tipo de movimiento no soportado: {$type}");
            }

            return $model->movements()->create([
                'type' => $type,
                'reason' => $type === 'desecho_mp' ? ($data['reason'] ?? 'otro') : null,
                'cantidad' => $quantity,
                // Se congela el volumen unitario del momento: si la ficha cambia, la anulación sigue cuadrando
                'volumen_unitario' => $model instanceof RawMaterial ? $model->volumen_unitario : 0,
                'neto' => $model instanceof RawMaterial ? $neto : null,
                'destination_or_source' => $data['destination_or_source'],
                'responsible_user' => $data['responsible_user'] ?? 'Supervisor de Planta',
                'notes' => $data['notes'] ?? null,
                'movement_date' => $data['movement_date'] ?? now()->format('Y-m-d'),
            ]);
        });
    }

    /**
     * Anulación contable: revierte el efecto en stock y marca el movimiento como anulado
     * (soft delete). El registro original se conserva para auditoría.
     */
    public function annulMovement(InventoryMovement $originalMovement, ?int $annulledBy = null): bool
    {
        return DB::transaction(function () use ($originalMovement, $annulledBy) {
            $movement = InventoryMovement::withTrashed()->lockForUpdate()->findOrFail($originalMovement->id);

            if ($movement->trashed()) {
                throw new Exception('Este movimiento ya fue anulado previamente.');
            }

            $quantity = (int) $movement->cantidad;
            $neto = $movement->net_amount;

            switch ($movement->type) {
                case 'entrada_mp':
                    $material = RawMaterial::withTrashed()->lockForUpdate()->findOrFail($movement->movable_id);
                    if ($material->unidades < $quantity) {
                        throw new Exception("No se puede anular. El inventario real de {$material->name} quedaría en negativo.");
                    }
                    $material->decrement('unidades', $quantity);
                    $material->stock_total = max(0, (float) $material->stock_total - $neto);
                    $material->save();
                    break;

                case 'salida_mp':
                case 'salida_mantenimiento':
                case 'desecho_mp':
                    $material = RawMaterial::withTrashed()->lockForUpdate()->findOrFail($movement->movable_id);
                    $material->unidades += $quantity;
                    $material->stock_total = (float) $material->stock_total + $neto;
                    $material->save();
                    break;

                case 'entrada_pt':
                    $product = Product::withTrashed()->lockForUpdate()->findOrFail($movement->movable_id);
                    if ($product->stock_bultos < $quantity) {
                        throw new Exception("No se puede anular. Ya se despacharon bultos de {$product->name}.");
                    }
                    $product->decrement('stock_bultos', $quantity);
                    break;

                case 'salida_pt':
                    $product = Product::withTrashed()->lockForUpdate()->findOrFail($movement->movable_id);
                    $product->increment('stock_bultos', $quantity);
                    break;

                default:
                    throw new Exception("Tipo de movimiento no soportado: {$movement->type}");
            }

            Log::info('Movimiento anulado', ['movement_id' => $movement->id, 'type' => $movement->type]);

            // Trazabilidad: quién anuló (el registro original se conserva con soft delete)
            $movement->annulled_by = $annulledBy ?? auth()->id();
            $movement->saveQuietly();

            return (bool) $movement->delete();
        });
    }
}
