<?php

namespace Tests\Feature;

use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\User;
use App\Services\InventoryMovementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Consumo y desecho de materia prima por peso: "se cargaron 350 kg a la tolva",
 * "se regaron 12 kg de un bulto abierto". El neto exacto sale del stock; los bultos se
 * informan o se estiman, sin pasar nunca de los que hay en bodega.
 */
class WeightExitTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->operador()->create();
    }

    /** 200 bultos de 25 kg = 5.000 kg */
    private function resin(array $attrs = []): RawMaterial
    {
        return RawMaterial::factory()->create($attrs + ['unit_type' => 'kg', 'volumen_unitario' => 25, 'unidades' => 200, 'stock_total' => 5000]);
    }

    private function consume(RawMaterial $material, array $data)
    {
        return $this->actingAs($this->user)->post(route('inventory.movements.store'), $data + [
            'type' => 'salida_mp',
            'id' => $material->id,
            'destination_or_source' => 'Extrusora 3',
            'movement_date' => now()->toDateString(),
        ]);
    }

    private function dispose(RawMaterial $material, array $data)
    {
        return $this->actingAs($this->user)->post(route('raw-materials.store-disposal'), $data + [
            'raw_material_id' => $material->id,
            'reason' => 'derrame',
            'notes' => 'Se volcó al trasladarlo a la extrusora.',
            'movement_date' => now()->toDateString(),
        ]);
    }

    // ── Consumo ──────────────────────────────────────────────────────────

    public function test_consumption_by_weight_takes_exact_kilos_and_estimates_bags()
    {
        $resin = $this->resin();

        $this->consume($resin, ['mode' => 'peso', 'net_quantity' => 350])
            ->assertRedirect(route('inventory.movements.index'))->assertSessionHasNoErrors();

        $resin->refresh();
        $this->assertEquals(4650, $resin->stock_total);
        $this->assertSame(186, $resin->unidades); // 350 / 25 = 14 bultos

        $movement = InventoryMovement::sole();
        $this->assertSame('salida_mp', $movement->type);
        $this->assertEquals(350, $movement->neto);
        $this->assertSame(14, $movement->cantidad);
        $this->assertSame($this->user->id, $movement->created_by);
    }

    public function test_consumption_in_tonnes()
    {
        $resin = $this->resin();

        $this->consume($resin, ['mode' => 'peso', 'net_quantity' => 1.5, 'net_unit' => 't'])->assertSessionHasNoErrors();

        $resin->refresh();
        $this->assertEquals(3500, $resin->stock_total);
        $this->assertSame(140, $resin->unidades);
    }

    public function test_part_of_an_open_bag_lowers_kilos_but_not_the_bag_count()
    {
        $resin = $this->resin();

        $this->consume($resin, ['mode' => 'peso', 'net_quantity' => 12])->assertSessionHasNoErrors();

        $resin->refresh();
        $this->assertEquals(4988, $resin->stock_total);
        $this->assertSame(200, $resin->unidades); // 12 / 25 = 0,48 → 0 bultos completos

        $this->assertSame(0, InventoryMovement::sole()->cantidad);
    }

    public function test_declared_bags_are_used_for_consumption()
    {
        $resin = $this->resin();

        $this->consume($resin, ['mode' => 'peso', 'net_quantity' => 347.5, 'quantity' => 14])->assertSessionHasNoErrors();

        $resin->refresh();
        $this->assertEquals(4652.5, $resin->stock_total);
        $this->assertSame(186, $resin->unidades);
    }

    public function test_consumption_by_weight_cannot_exceed_stock()
    {
        $resin = $this->resin(['unidades' => 2, 'stock_total' => 50]);

        $this->consume($resin, ['mode' => 'peso', 'net_quantity' => 60])
            ->assertSessionHasErrors(['error' => "Stock insuficiente para {$resin->name}. Disponible: 50 kg."]);

        $this->assertEquals(50, $resin->fresh()->stock_total);
        $this->assertSame(0, InventoryMovement::count());
    }

    public function test_declared_bags_cannot_exceed_bags_in_stock()
    {
        $resin = $this->resin(['unidades' => 2, 'stock_total' => 50]);

        $this->consume($resin, ['mode' => 'peso', 'net_quantity' => 40, 'quantity' => 3])->assertSessionHasErrors('error');
        $this->assertSame(2, $resin->fresh()->unidades);
    }

    public function test_estimated_bags_never_exceed_bags_in_stock()
    {
        // Ingresaron 5.010,5 kg por peso (≈ 200 bultos); se consume todo el peso
        $resin = $this->resin(['unidades' => 200, 'stock_total' => 5010.5]);

        $this->consume($resin, ['mode' => 'peso', 'net_quantity' => 5010.5])->assertSessionHasNoErrors();

        $resin->refresh();
        $this->assertEquals(0, $resin->stock_total);
        $this->assertSame(0, $resin->unidades);
    }

    public function test_annulling_a_consumption_by_weight_returns_the_exact_kilos()
    {
        $resin = $this->resin();
        $this->consume($resin, ['mode' => 'peso', 'net_quantity' => 362.75]);

        app(InventoryMovementService::class)->annulMovement(InventoryMovement::sole(), $this->user->id);

        $resin->refresh();
        $this->assertEquals(5000, $resin->stock_total);
        $this->assertSame(200, $resin->unidades);
    }

    public function test_consumption_by_bags_keeps_working()
    {
        $resin = $this->resin();

        $this->consume($resin, ['quantity' => 4])->assertSessionHasNoErrors(); // sin "mode": por bultos

        $resin->refresh();
        $this->assertEquals(4900, $resin->stock_total);
        $this->assertSame(196, $resin->unidades);
        $this->assertEquals(100, InventoryMovement::sole()->neto);
    }

    public function test_weight_mode_requires_the_total_for_consumption()
    {
        $this->consume($this->resin(), ['mode' => 'peso'])
            ->assertSessionHasErrors(['net_quantity' => 'Indica el peso o volumen total que sale.']);
    }

    public function test_tonnes_are_rejected_for_liquid_consumption()
    {
        $oil = $this->resin(['unit_type' => 'l', 'volumen_unitario' => 20, 'unidades' => 10, 'stock_total' => 200]);

        $this->consume($oil, ['mode' => 'peso', 'net_quantity' => 1, 'net_unit' => 't'])->assertSessionHasErrors('net_unit');
        $this->assertSame(0, InventoryMovement::count());
    }

    public function test_liquid_consumption_in_liters()
    {
        $oil = $this->resin(['unit_type' => 'l', 'volumen_unitario' => 20, 'unidades' => 10, 'stock_total' => 200]);

        $this->consume($oil, ['mode' => 'peso', 'net_quantity' => 7.5])->assertSessionHasNoErrors();

        $oil->refresh();
        $this->assertEquals(192.5, $oil->stock_total);
        $this->assertSame(10, $oil->unidades); // 7,5 / 20 = 0,375 → caneca abierta
    }

    public function test_finished_product_ignores_weight_fields_and_counts_bags()
    {
        $product = Product::create(['name' => 'Funda', 'specification' => '32x65', 'stock_bultos' => 10]);

        $this->actingAs($this->user)->post(route('inventory.movements.store'), [
            'type' => 'salida_pt', 'id' => $product->id, 'quantity' => 3,
            'mode' => 'peso', 'net_quantity' => 999, // se ignoran: el producto siempre va en bultos
            'destination_or_source' => 'Cliente Armenia', 'movement_date' => now()->toDateString(),
        ])->assertSessionHasNoErrors();

        $this->assertSame(7, $product->fresh()->stock_bultos);
        $this->assertNull(InventoryMovement::sole()->neto);
    }

    // ── Desecho ──────────────────────────────────────────────────────────

    public function test_disposal_by_weight_takes_exact_kilos_with_reason()
    {
        $resin = $this->resin();

        $this->dispose($resin, ['mode' => 'peso', 'net_quantity' => 12])
            ->assertRedirect(route('raw-materials.index'))->assertSessionHasNoErrors();

        $resin->refresh();
        $this->assertEquals(4988, $resin->stock_total);
        $this->assertSame(200, $resin->unidades);

        $movement = InventoryMovement::sole();
        $this->assertSame('desecho_mp', $movement->type);
        $this->assertSame('derrame', $movement->reason);
        $this->assertEquals(12, $movement->neto);
    }

    public function test_disposal_by_weight_cannot_exceed_stock_and_annulment_restores_it()
    {
        $resin = $this->resin(['unidades' => 1, 'stock_total' => 25]);

        $this->dispose($resin, ['mode' => 'peso', 'net_quantity' => 30])->assertSessionHasErrors('error');
        $this->assertSame(0, InventoryMovement::count());

        $this->dispose($resin, ['mode' => 'peso', 'net_quantity' => 25])->assertSessionHasNoErrors();
        $this->assertEquals(0, $resin->fresh()->stock_total);
        $this->assertSame(0, $resin->fresh()->unidades);

        app(InventoryMovementService::class)->annulMovement(InventoryMovement::sole(), $this->user->id);
        $this->assertEquals(25, $resin->fresh()->stock_total);
        $this->assertSame(1, $resin->fresh()->unidades);
    }

    public function test_disposal_weight_mode_requires_the_total()
    {
        $this->dispose($this->resin(), ['mode' => 'peso'])
            ->assertSessionHasErrors(['net_quantity' => 'Indica el peso o volumen total que se desecha.']);
    }

    public function test_disposal_by_bags_keeps_working()
    {
        $resin = $this->resin();

        $this->dispose($resin, ['quantity' => 2])->assertSessionHasNoErrors();

        $this->assertEquals(4950, $resin->fresh()->stock_total);
        $this->assertSame(198, $resin->fresh()->unidades);
    }

    // ── Vistas ───────────────────────────────────────────────────────────

    public function test_kardex_marks_open_bag_consumption()
    {
        $resin = $this->resin();
        $this->consume($resin, ['mode' => 'peso', 'net_quantity' => 12]);

        $this->actingAs($this->user)->get(route('inventory.movements.index'))
            ->assertOk()->assertSee('−12,00 kg')->assertSee('bulto abierto');
    }

    public function test_exit_forms_offer_the_weight_option()
    {
        $this->resin();

        $this->actingAs($this->user)->get(route('inventory.movements.create', ['tipo' => 'salida_mp']))
            ->assertOk()->assertSee('¿Cómo mides lo que sale?')->assertSee('Por peso o volumen total');
        $this->actingAs($this->user)->get(route('raw-materials.create-disposal'))
            ->assertOk()->assertSee('¿Cómo mides lo que se desecha?')->assertSee('t (toneladas)');
    }
}
