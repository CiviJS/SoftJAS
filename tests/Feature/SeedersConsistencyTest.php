<?php

namespace Tests\Feature;

use App\Models\InventoryMovement;
use App\Models\Machine;
use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\TypeMaterial;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RecentMovementsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeedersConsistencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seed_builds_a_complete_plant()
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(5, TypeMaterial::count());
        $this->assertSame(3, RawMaterial::count());
        $this->assertSame(4, Product::count());
        $this->assertSame(35, Machine::count());
        $this->assertGreaterThan(30, InventoryMovement::where('movement_date', '>=', now()->subDays(29)->toDateString())->count());

        // El lubricante queda en una clasificación que el formulario de mantenimiento encuentra
        $this->assertNotEmpty(app(\App\Services\RawMaterialService::class)->getMaterialsByType('lubricantes'));
    }

    public function test_recent_movements_keep_stock_consistent_with_the_kardex()
    {
        $this->seed(DatabaseSeeder::class);

        // Para producto terminado: stock = sembrado inicial + entradas − salidas de los movimientos recientes
        $initial = ['Funda Azul Bananera' => 85, 'Polytubo Transparente' => 30, 'Tubopack' => 120, 'Antisolar 1/4' => 15];
        $since = now()->subDays(29)->toDateString();

        foreach (Product::all() as $product) {
            $in = $product->movements()->where('type', 'entrada_pt')->where('movement_date', '>=', $since)->sum('cantidad');
            $out = $product->movements()->where('type', 'salida_pt')->where('movement_date', '>=', $since)->sum('cantidad');

            $this->assertSame($initial[$product->name] + $in - $out, $product->stock_bultos, $product->name);
            $this->assertGreaterThanOrEqual(0, $product->stock_bultos);
        }

        // Materia prima: unidades nunca negativas y neto = unidades × contenido
        foreach (RawMaterial::all() as $material) {
            $this->assertGreaterThanOrEqual(0, $material->unidades);
            $this->assertEqualsWithDelta($material->unidades * (float) $material->volumen_unitario, (float) $material->stock_total, 0.01, $material->name);
        }
    }

    public function test_recent_movements_seeder_is_idempotent_and_safe_without_catalog()
    {
        // Sin catálogo no hace nada
        $this->seed(RecentMovementsSeeder::class);
        $this->assertSame(0, InventoryMovement::count());

        $this->seed(DatabaseSeeder::class);
        $count = InventoryMovement::count();
        $this->seed(RecentMovementsSeeder::class);
        $this->assertSame($count, InventoryMovement::count());
    }
}
