<?php

namespace Database\Seeders;

use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\RawMaterial;
use App\Services\InventoryMovementService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Datos de demostración para la gráfica del dashboard: movimientos de los últimos 30 días.
 *
 * Pasa por InventoryMovementService (igual que la interfaz), así el stock de cada material
 * y producto queda cuadrado con su kardex. Solo corre si no hay movimientos recientes.
 */
class RecentMovementsSeeder extends Seeder
{
    public function run(InventoryMovementService $movements): void
    {
        $since = Carbon::today()->subDays(29)->toDateString();

        if (InventoryMovement::withTrashed()->where('movement_date', '>=', $since)->exists()) {
            $this->command?->info('RecentMovementsSeeder: ya hay movimientos recientes, se omite.');
            return;
        }

        $materials = RawMaterial::orderBy('id')->get();
        $products = Product::orderBy('id')->get();

        if ($materials->isEmpty() || $products->isEmpty()) {
            return;
        }

        mt_srand(2026); // datos reproducibles

        // Trazabilidad: los movimientos de demostración quedan a nombre del superusuario
        if ($owner = \App\Models\User::where('role', \App\Models\User::SUPERADMIN)->first()) {
            auth()->setUser($owner);
        }

        for ($i = 29; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $weekend = $date->isSunday();

            // Ingreso de materia prima un par de veces por semana
            if ($date->isMonday() || $date->isThursday()) {
                $material = $materials[mt_rand(0, $materials->count() - 1)];
                $movements->registerMovement([
                    'type' => 'entrada_mp',
                    'id' => $material->id,
                    'quantity' => mt_rand(8, 30),
                    'destination_or_source' => 'Proveedor ' . ($material->brand ?: 'general'),
                    'responsible_user' => 'Almacén',
                    'movement_date' => $date->toDateString(),
                ]);
            }

            if ($weekend) {
                continue;
            }

            // Consumo diario de materia prima (solo si hay stock)
            $material = $materials[mt_rand(0, $materials->count() - 1)]->fresh();
            $consumo = min($material->unidades, mt_rand(2, 9));
            if ($consumo > 0) {
                $movements->registerMovement([
                    'type' => 'salida_mp',
                    'id' => $material->id,
                    'quantity' => $consumo,
                    'destination_or_source' => 'Extrusora ' . mt_rand(1, 12),
                    'responsible_user' => 'Supervisor de Planta',
                    'movement_date' => $date->toDateString(),
                ]);
            }

            // Producción diaria
            $product = $products[mt_rand(0, $products->count() - 1)];
            $movements->registerMovement([
                'type' => 'entrada_pt',
                'id' => $product->id,
                'quantity' => mt_rand(10, 40),
                'destination_or_source' => 'Línea ' . mt_rand(1, 3),
                'responsible_user' => 'Supervisor de Planta',
                'movement_date' => $date->toDateString(),
            ]);

            // Despachos casi todos los días
            if (mt_rand(1, 10) <= 7) {
                $product = $products[mt_rand(0, $products->count() - 1)]->fresh();
                $despacho = min($product->stock_bultos, mt_rand(10, 45));
                if ($despacho > 0) {
                    $movements->registerMovement([
                        'type' => 'salida_pt',
                        'id' => $product->id,
                        'quantity' => $despacho,
                        'destination_or_source' => ['Cliente Armenia', 'Cliente Urabá', 'Cliente Santa Marta'][mt_rand(0, 2)],
                        'responsible_user' => 'Despachos',
                        'movement_date' => $date->toDateString(),
                    ]);
                }
            }
        }
    }
}
