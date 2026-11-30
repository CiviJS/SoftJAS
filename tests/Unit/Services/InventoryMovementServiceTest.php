<?php

namespace Tests\Unit\Services;

use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\RawMaterial;
use App\Services\InventoryMovementService;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryMovementServiceTest extends TestCase
{
    use RefreshDatabase;

    private InventoryMovementService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(InventoryMovementService::class);
    }

    private function material(int $unidades = 10, float $volumen = 20): RawMaterial
    {
        return RawMaterial::factory()->create([
            'unidades' => $unidades, 'volumen_unitario' => $volumen, 'stock_total' => $unidades * $volumen, 'unit_type' => 'l',
        ]);
    }

    private function product(int $bultos = 0): Product
    {
        return Product::create(['name' => 'Funda', 'specification' => '32x65', 'stock_bultos' => $bultos]);
    }

    private function move(string $type, int $id, int $qty, array $extra = []): InventoryMovement
    {
        return $this->service->registerMovement(array_merge([
            'type' => $type, 'id' => $id, 'quantity' => $qty,
            'destination_or_source' => 'X', 'movement_date' => now()->toDateString(),
        ], $extra));
    }

    // ─── Registro ───

    public function test_every_raw_material_outflow_type_discounts_units_and_net()
    {
        foreach (['salida_mp', 'salida_mantenimiento', 'desecho_mp'] as $type) {
            $material = $this->material(10, 20);
            $this->move($type, $material->id, 2, ['reason' => 'danado']);

            $material->refresh();
            $this->assertSame(8, $material->unidades, $type);
            $this->assertEquals(160.0, (float) $material->stock_total, $type);
        }
    }

    public function test_movement_freezes_unit_volume_and_default_responsible()
    {
        $material = $this->material(5, 25);
        $movement = $this->move('entrada_mp', $material->id, 4);

        $this->assertEquals(25.0, (float) $movement->volumen_unitario);
        $this->assertSame('Supervisor de Planta', $movement->responsible_user);
        $this->assertNull($movement->reason);
        $this->assertSame(RawMaterial::class, $movement->movable_type);
    }

    public function test_product_movements_store_zero_volume()
    {
        $movement = $this->move('entrada_pt', $this->product()->id, 3);

        $this->assertEquals(0.0, (float) $movement->volumen_unitario);
    }

    public function test_disposal_without_reason_defaults_to_other()
    {
        $movement = $this->move('desecho_mp', $this->material()->id, 1);

        $this->assertSame('otro', $movement->reason);
    }

    public function test_reason_is_ignored_for_non_disposal_types()
    {
        $movement = $this->move('salida_mp', $this->material()->id, 1, ['reason' => 'vencido']);

        $this->assertNull($movement->reason);
    }

    public function test_net_stock_never_goes_negative_by_rounding()
    {
        $material = RawMaterial::factory()->create(['unidades' => 2, 'volumen_unitario' => 10, 'stock_total' => 19.99]);
        $this->move('salida_mp', $material->id, 2);

        $this->assertEquals(0.0, (float) $material->fresh()->stock_total);
    }

    public function test_rejects_zero_quantity_and_unknown_types()
    {
        $material = $this->material();

        $this->assertThrows(fn () => $this->move('salida_mp', $material->id, 0), Exception::class, 'mayor a cero');
        $this->assertThrows(fn () => $this->move('robo', $material->id, 1), Exception::class, 'no soportado');
        $this->assertSame(0, InventoryMovement::count());
    }

    public function test_insufficient_stock_rolls_back_and_creates_nothing()
    {
        $product = $this->product(2);

        $this->assertThrows(fn () => $this->move('salida_pt', $product->id, 3), Exception::class, 'Stock insuficiente');
        $this->assertSame(2, $product->fresh()->stock_bultos);
        $this->assertSame(0, InventoryMovement::count());
    }

    // ─── Anulación de cada tipo ───

    public function test_annul_raw_material_entry()
    {
        $material = $this->material(0, 20);
        $entry = $this->move('entrada_mp', $material->id, 5);

        $this->assertTrue($this->service->annulMovement($entry));
        $material->refresh();
        $this->assertSame(0, $material->unidades);
        $this->assertEquals(0.0, (float) $material->stock_total);
    }

    public function test_annul_raw_material_entry_is_blocked_when_already_consumed()
    {
        $material = $this->material(0, 20);
        $entry = $this->move('entrada_mp', $material->id, 5);
        $this->move('salida_mp', $material->id, 4);

        $this->assertThrows(fn () => $this->service->annulMovement($entry), Exception::class, 'negativo');
        $this->assertFalse($entry->fresh()->trashed());
    }

    public function test_annul_outflows_return_stock()
    {
        foreach (['salida_mp', 'salida_mantenimiento', 'desecho_mp'] as $type) {
            $material = $this->material(10, 20);
            $movement = $this->move($type, $material->id, 3);
            $this->service->annulMovement($movement);

            $material->refresh();
            $this->assertSame(10, $material->unidades, $type);
            $this->assertEquals(200.0, (float) $material->stock_total, $type);
        }

        $product = $this->product(10);
        $this->service->annulMovement($this->move('salida_pt', $product->id, 4));
        $this->assertSame(10, $product->fresh()->stock_bultos);
    }

    public function test_annul_uses_frozen_volume_even_if_the_sheet_changed()
    {
        $material = $this->material(10, 20);
        $movement = $this->move('salida_mp', $material->id, 2); // 40 L
        $material->update(['volumen_unitario' => 50]);

        $this->service->annulMovement($movement);

        $this->assertEquals(200.0, (float) $material->fresh()->stock_total);
    }

    public function test_annul_twice_fails()
    {
        $movement = $this->move('entrada_pt', $this->product()->id, 1);
        $this->service->annulMovement($movement);

        $this->assertThrows(fn () => $this->service->annulMovement($movement), Exception::class, 'ya fue anulado');
    }

    public function test_annul_works_for_deactivated_items()
    {
        $material = $this->material(10, 20);
        $movement = $this->move('salida_mp', $material->id, 2);
        $material->delete();

        $this->service->annulMovement($movement);

        $this->assertSame(10, RawMaterial::withTrashed()->find($material->id)->unidades);
    }

    // ─── Historial, filtros y conteos ───

    public function test_history_filters_and_group_counts()
    {
        $material = $this->material(50, 1);
        $product = $this->product(50);

        $this->move('entrada_mp', $material->id, 1, ['movement_date' => now()->subDays(10)->toDateString()]);
        $this->move('salida_mp', $material->id, 1, ['destination_or_source' => 'Extrusora 7']);
        $this->move('desecho_mp', $material->id, 1, ['reason' => 'vencido']);
        $this->move('salida_pt', $product->id, 1, ['responsible_user' => 'Laura Despachos']);
        $annulled = $this->move('entrada_pt', $product->id, 1);
        $this->service->annulMovement($annulled);

        $counts = $this->service->getGroupCounts();
        $this->assertSame(['todos' => 4, 'entradas' => 1, 'salidas' => 2, 'desechos' => 1, 'anulados' => 1], $counts);

        $this->assertSame(1, $this->service->getHistory(['grupo' => 'anulados'])->total());
        $this->assertSame(1, $this->service->getHistory(['q' => 'Extrusora 7'])->total());
        $this->assertSame(1, $this->service->getHistory(['q' => 'Laura'])->total());
        $this->assertSame(3, $this->service->getHistory(['q' => $material->name])->total());
        $this->assertSame(1, $this->service->getHistory(['hasta' => now()->subDays(5)->toDateString()])->total());
        $this->assertSame(3, $this->service->getHistory(['desde' => now()->toDateString()])->total());
        $this->assertSame(1, $this->service->getHistory(['producto' => $product->id])->total());

        // Más reciente primero
        $first = $this->service->getHistory()->first();
        $this->assertSame(now()->toDateString(), $first->movement_date->toDateString());
    }

    public function test_history_paginates()
    {
        $product = $this->product();
        for ($i = 0; $i < 25; $i++) {
            $this->move('entrada_pt', $product->id, 1);
        }

        $page = $this->service->getHistory([], 20);
        $this->assertSame(25, $page->total());
        $this->assertSame(2, $page->lastPage());
    }
}
