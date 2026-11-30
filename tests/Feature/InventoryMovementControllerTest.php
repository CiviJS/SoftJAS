<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\InventoryMovement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryMovementControllerTest extends TestCase
{
    use RefreshDatabase;


    public function test_index_loads_movements_history()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('inventory.movements.index'));

        $response->assertStatus(200);
        $response->assertViewIs('inventory_movements.index');
    }

    public function test_create_view_loads()
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('inventory.movements.create'))
            ->assertOk()
            ->assertViewHasAll(['materials', 'products']);
    }


    public function test_store_registers_movement_correctly()
    {
        $user = User::factory()->create();
        $material = RawMaterial::factory()->create(['unidades' => 10, 'volumen_unitario' => 20, 'stock_total' => 200]);

        $payload = [
            'type' => 'salida_mp',
            'id' => $material->id,
            'quantity' => 5,
            'destination_or_source' => 'Extrusora 1',
            'movement_date' => now()->format('Y-m-d'),
            'notes' => 'Consumo de pruebas'
        ];

        $response = $this->actingAs($user)->post(route('inventory.movements.store'), $payload);

        $response->assertRedirect(route('inventory.movements.index'));

        $material->refresh();
        $this->assertSame(5, $material->unidades);
        $this->assertEquals(100.00, (float) $material->stock_total);
        $this->assertDatabaseHas('inventory_movements', [
            'movable_id' => $material->id,
            'type' => 'salida_mp',
            'cantidad' => 5,
            'responsible_user' => $user->name,
        ]);
    }

    public function test_store_rejects_movement_when_stock_is_insufficient()
    {
        $user = User::factory()->create();
        $product = Product::create(['name' => 'Funda', 'specification' => '32x65', 'stock_bultos' => 3]);

        $response = $this->actingAs($user)->post(route('inventory.movements.store'), [
            'type' => 'salida_pt',
            'id' => $product->id,
            'quantity' => 10,
            'destination_or_source' => 'Cliente',
            'movement_date' => now()->toDateString(),
        ]);

        $response->assertSessionHasErrors('error');
        $this->assertSame(3, $product->fresh()->stock_bultos);
        $this->assertSame(0, InventoryMovement::count());
    }

    public function test_store_validates_that_item_exists_in_the_right_table()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('inventory.movements.store'), [
            'type' => 'entrada_pt',
            'id' => 999,
            'quantity' => 1,
            'destination_or_source' => 'Planta',
            'movement_date' => now()->toDateString(),
        ]);

        $response->assertSessionHasErrors('id');
    }

    public function test_store_rejects_future_dates()
    {
        $user = User::factory()->create();
        $product = Product::create(['name' => 'Funda', 'specification' => '32x65', 'stock_bultos' => 0]);

        $this->actingAs($user)->post(route('inventory.movements.store'), [
            'type' => 'entrada_pt',
            'id' => $product->id,
            'quantity' => 1,
            'destination_or_source' => 'Planta',
            'movement_date' => now()->addDays(3)->toDateString(),
        ])->assertSessionHasErrors('movement_date');
    }

    public function test_annul_reverts_stock_and_keeps_audit_record()
    {
        $user = User::factory()->create();
        $product = Product::create(['name' => 'Funda', 'specification' => '32x65', 'stock_bultos' => 0]);

        $this->actingAs($user)->post(route('inventory.movements.store'), [
            'type' => 'entrada_pt',
            'id' => $product->id,
            'quantity' => 12,
            'destination_or_source' => 'Línea 2',
            'movement_date' => now()->toDateString(),
        ]);

        $movement = InventoryMovement::first();
        $this->assertSame(12, $product->fresh()->stock_bultos);

        $this->actingAs($user)->post(route('inventory.movements.annul', $movement))
            ->assertRedirect(route('inventory.movements.index'));

        $this->assertSame(0, $product->fresh()->stock_bultos);
        $this->assertSoftDeleted('inventory_movements', ['id' => $movement->id]);

        // El historial muestra el movimiento anulado (no desaparece)
        $this->actingAs($user)->get(route('inventory.movements.index'))->assertSee('Anulado');
    }

    public function test_annul_entry_is_blocked_if_stock_was_already_consumed()
    {
        $user = User::factory()->create();
        $product = Product::create(['name' => 'Funda', 'specification' => '32x65', 'stock_bultos' => 0]);

        $base = ['id' => $product->id, 'destination_or_source' => 'X', 'movement_date' => now()->toDateString()];
        $this->actingAs($user)->post(route('inventory.movements.store'), $base + ['type' => 'entrada_pt', 'quantity' => 10]);
        $this->actingAs($user)->post(route('inventory.movements.store'), $base + ['type' => 'salida_pt', 'quantity' => 8]);

        $entry = InventoryMovement::where('type', 'entrada_pt')->first();

        $this->actingAs($user)->post(route('inventory.movements.annul', $entry))->assertSessionHasErrors('error');
        $this->assertSame(2, $product->fresh()->stock_bultos);
    }
}
