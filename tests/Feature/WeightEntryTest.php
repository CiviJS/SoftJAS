<?php

namespace Tests\Feature;

use App\Models\InventoryMovement;
use App\Models\RawMaterial;
use App\Models\TypeMaterial;
use App\Models\User;
use App\Services\InventoryMovementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Ingreso por peso total: la carga llega como "5 toneladas" sin decir cuántos bultos trae.
 * El neto exacto es el dato contable; los bultos se informan o se estiman.
 */
class WeightEntryTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    private function resin(array $attrs = []): RawMaterial
    {
        return RawMaterial::factory()->create($attrs + ['unit_type' => 'kg', 'volumen_unitario' => 25, 'unidades' => 0, 'stock_total' => 0]);
    }

    private function entry(RawMaterial $material, array $data)
    {
        return $this->actingAs($this->user)->post(route('raw-materials.store-entry'), $data + [
            'raw_material_id' => $material->id,
            'destination_or_source' => 'Esenttia',
            'movement_date' => now()->toDateString(),
        ]);
    }

    public function test_entry_in_tonnes_adds_exact_kilos_and_estimates_bags()
    {
        $resin = $this->resin();

        $this->entry($resin, ['mode' => 'peso', 'net_quantity' => 5, 'net_unit' => 't'])
            ->assertRedirect(route('raw-materials.index'))->assertSessionHasNoErrors();

        $resin->refresh();
        $this->assertEquals(5000, $resin->stock_total);
        $this->assertSame(200, $resin->unidades);

        $movement = InventoryMovement::sole();
        $this->assertEquals(5000, $movement->neto);
        $this->assertSame(200, $movement->cantidad);
    }

    public function test_odd_weight_keeps_exact_kilos_and_annulment_reverts_them()
    {
        $resin = $this->resin();

        $this->entry($resin, ['mode' => 'peso', 'net_quantity' => 5010.5]);

        $resin->refresh();
        $this->assertEquals(5010.5, $resin->stock_total);
        $this->assertSame(200, $resin->unidades); // 5010,5 / 25 = 200,4 → 200

        $movement = InventoryMovement::sole();
        $this->assertTrue($movement->isByWeight());
        $this->assertEquals(5010.5, $movement->net_amount);

        app(InventoryMovementService::class)->annulMovement($movement, $this->user->id);

        $resin->refresh();
        $this->assertEquals(0, $resin->stock_total);
        $this->assertSame(0, $resin->unidades);
    }

    public function test_declared_bags_are_used_instead_of_the_estimate()
    {
        $resin = $this->resin();

        $this->entry($resin, ['mode' => 'peso', 'net_quantity' => 4980, 'quantity' => 199]);

        $resin->refresh();
        $this->assertEquals(4980, $resin->stock_total);
        $this->assertSame(199, $resin->unidades);
    }

    public function test_tonnes_are_rejected_for_liquids()
    {
        $oil = $this->resin(['unit_type' => 'l', 'volumen_unitario' => 20]);

        $this->entry($oil, ['mode' => 'peso', 'net_quantity' => 2, 'net_unit' => 't'])->assertSessionHasErrors('net_unit');
        $this->assertSame(0, InventoryMovement::count());
    }

    public function test_weight_mode_requires_the_total()
    {
        $this->entry($this->resin(), ['mode' => 'peso'])
            ->assertSessionHasErrors(['net_quantity' => 'Indica el peso o volumen total que llegó.']);
    }

    public function test_bag_mode_keeps_working_and_stores_the_net()
    {
        $resin = $this->resin();

        $this->entry($resin, ['quantity' => 10])->assertSessionHasNoErrors(); // sin "mode": por bultos

        $this->assertEquals(250, $resin->fresh()->stock_total);
        $movement = InventoryMovement::sole();
        $this->assertEquals(250, $movement->neto);
        $this->assertFalse($movement->isByWeight());
    }

    public function test_finished_product_and_maintenance_do_not_accept_weight()
    {
        $service = app(InventoryMovementService::class);
        $product = \App\Models\Product::create(['name' => 'Funda', 'specification' => '32x65', 'stock_bultos' => 10]);

        foreach ([['salida_pt', $product->id], ['salida_mantenimiento', $this->resin(['unidades' => 5, 'stock_total' => 125])->id]] as [$type, $id]) {
            try {
                $service->registerMovement(['type' => $type, 'id' => $id, 'net_quantity' => 5, 'destination_or_source' => 'X']);
                $this->fail("{$type} no debería aceptar peso");
            } catch (\Exception $e) {
                $this->assertSame('Este tipo de movimiento no se puede registrar por peso.', $e->getMessage());
            }
        }

        $this->assertSame(0, InventoryMovement::count());
    }

    public function test_new_material_can_be_created_with_its_initial_load()
    {
        $type = TypeMaterial::factory()->create();

        $this->actingAs($this->user)->post(route('raw-materials.store'), [
            'type_material_id' => $type->id, 'name' => 'Polietileno AD', 'volumen_unitario' => 25,
            'unit_type' => 'kg', 'min_alert_unidades' => 10,
            'initial_net' => 5, 'initial_unit' => 't', 'initial_source' => 'Esenttia, remisión 4471',
        ])->assertRedirect(route('raw-materials.index'))->assertSessionHasNoErrors();

        $material = RawMaterial::where('name', 'Polietileno AD')->sole();
        $this->assertEquals(5000, $material->stock_total);
        $this->assertSame(200, $material->unidades);

        $movement = InventoryMovement::sole();
        $this->assertSame('entrada_mp', $movement->type);
        $this->assertSame('Esenttia, remisión 4471', $movement->destination_or_source);
        $this->assertSame($this->user->id, $movement->created_by);
    }

    public function test_new_material_without_initial_load_starts_at_zero()
    {
        $type = TypeMaterial::factory()->create();

        $this->actingAs($this->user)->post(route('raw-materials.store'), [
            'type_material_id' => $type->id, 'name' => 'Pigmento', 'volumen_unitario' => 25,
            'unit_type' => 'kg', 'min_alert_unidades' => 10,
        ])->assertSessionHasNoErrors();

        $this->assertSame(0, InventoryMovement::count());
        $this->assertEquals(0, RawMaterial::where('name', 'Pigmento')->sole()->stock_total);
    }

    public function test_initial_load_needs_a_supplier_and_rolls_back_together()
    {
        $type = TypeMaterial::factory()->create();

        $this->actingAs($this->user)->post(route('raw-materials.store'), [
            'type_material_id' => $type->id, 'name' => 'Aceite', 'volumen_unitario' => 20,
            'unit_type' => 'l', 'min_alert_unidades' => 2, 'initial_net' => 3, 'initial_unit' => 't',
        ])->assertSessionHasErrors(['initial_source', 'initial_unit']);

        $this->assertSame(0, RawMaterial::count());
    }

    public function test_kardex_shows_exact_weight_for_weight_entries()
    {
        $resin = $this->resin();
        $this->entry($resin, ['mode' => 'peso', 'net_quantity' => 5010.5]);

        $this->actingAs($this->user)->get(route('inventory.movements.index'))
            ->assertOk()->assertSee('+5.010,50 kg')->assertSee('por peso');
    }

    public function test_entry_and_create_forms_render_the_weight_options()
    {
        $this->resin();

        $this->actingAs($this->user)->get(route('raw-materials.create-entry'))
            ->assertOk()->assertSee('Por peso o volumen total')->assertSee('t (toneladas)');
        $this->actingAs($this->user)->get(route('raw-materials.create'))
            ->assertOk()->assertSee('¿Llega material ahora?');
    }
}
