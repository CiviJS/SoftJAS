<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\RawMaterial;
use App\Models\TypeMaterial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RawMaterialControllerTest extends TestCase
{
    use RefreshDatabase;


    public function test_index_returns_raw_materials_view()
    {
        $user = User::factory()->create();
        RawMaterial::factory()->count(2)->create();

        $response = $this->actingAs($user)->get(route('raw-materials.index'));

        $response->assertStatus(200);
        $response->assertViewIs('raw_materials.index');
    }

    public function test_create_and_entry_views_load()
    {
        $user = User::factory()->create();
        RawMaterial::factory()->create();

        $this->actingAs($user)->get(route('raw-materials.create'))->assertOk();
        $this->actingAs($user)->get(route('raw-materials.create-entry'))->assertOk();
    }


    public function test_store_creates_new_raw_material_correctly()
    {
        $user = User::factory()->create();
        $type = TypeMaterial::factory()->create();

        $payload = [
            'type_material_id' => $type->id,
            'name' => 'Madera de Pino 2x4',
            'brand' => 'Maderas del Bosque',
            'volumen_unitario' => 1.2,
            'unit_type' => 'ml',
            'min_alert_unidades' => 5
        ];

        $response = $this->actingAs($user)->post(route('raw-materials.store'), $payload);

        $response->assertRedirect(route('raw-materials.index'));
        $this->assertDatabaseHas('raw_materials', [
            'name' => 'Madera de Pino 2x4',
            'unidades' => 0,
        ]);
    }

    public function test_update_persists_changes_via_route_model_binding()
    {
        $user = User::factory()->create();
        $material = RawMaterial::factory()->create(['name' => 'Nombre viejo', 'unidades' => 4, 'volumen_unitario' => 10, 'stock_total' => 40]);

        $response = $this->actingAs($user)->put(route('raw-materials.update', $material), [
            'type_material_id' => $material->type_material_id,
            'name' => 'Nombre nuevo',
            'brand' => 'Mobil',
            'volumen_unitario' => 25,
            'unit_type' => 'kg',
            'min_alert_unidades' => 2,
        ]);

        $response->assertRedirect(route('raw-materials.index'));

        $material->refresh();
        $this->assertSame('Nombre nuevo', $material->name);
        // Cambiar el contenido por envase recalcula el neto sobre las unidades existentes
        $this->assertEquals(100.0, (float) $material->stock_total);
        $this->assertSame(4, $material->unidades);
    }

    public function test_store_entry_increments_stock_in_the_material_unit()
    {
        $user = User::factory()->create();
        $material = RawMaterial::factory()->create(['unit_type' => 'ml', 'volumen_unitario' => 500, 'unidades' => 1, 'stock_total' => 500]);

        $response = $this->actingAs($user)->post(route('raw-materials.store-entry'), [
            'raw_material_id' => $material->id,
            'quantity' => 3,
            'destination_or_source' => 'Proveedor CRC',
            'movement_date' => now()->toDateString(),
        ]);

        $response->assertRedirect(route('raw-materials.index'));

        $material->refresh();
        $this->assertSame(4, $material->unidades);
        // Antes se dividía entre 1000 solo en las entradas de ml (dejaba el neto inconsistente)
        $this->assertEquals(2000.0, (float) $material->stock_total);
        $this->assertDatabaseHas('inventory_movements', ['movable_id' => $material->id, 'type' => 'entrada_mp', 'cantidad' => 3]);
    }

    public function test_destroy_deletes_raw_material_via_route_model_binding()
    {
        $user = User::factory()->create();
        $material = RawMaterial::factory()->create();

        $response = $this->actingAs($user)->delete(route('raw-materials.delete', $material));

        $response->assertRedirect(route('raw-materials.index'));
        $this->assertSoftDeleted('raw_materials', [
            'id' => $material->id
        ]);
    }
}
