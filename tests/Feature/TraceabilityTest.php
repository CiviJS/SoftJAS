<?php

namespace Tests\Feature;

use App\Models\InventoryMovement;
use App\Models\Machine;
use App\Models\MachineMaintenance;
use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\TypeMaterial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Cada registro guarda el usuario que lo creó, y cada anulación quién la hizo.
 */
class TraceabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_movement_type_records_its_creator()
    {
        $operator = User::factory()->operador()->create(['name' => 'Carlos Ruiz']);
        $material = RawMaterial::factory()->create(['unidades' => 20, 'volumen_unitario' => 1, 'stock_total' => 20]);
        $product = Product::create(['name' => 'Funda', 'specification' => 'x', 'stock_bultos' => 10]);
        $today = now()->toDateString();

        $this->actingAs($operator)->post(route('raw-materials.store-entry'), ['raw_material_id' => $material->id, 'quantity' => 1, 'destination_or_source' => 'Prov', 'movement_date' => $today]);
        $this->actingAs($operator)->post(route('raw-materials.store-disposal'), ['raw_material_id' => $material->id, 'quantity' => 1, 'reason' => 'danado', 'notes' => 'Se rompió', 'movement_date' => $today]);
        $this->actingAs($operator)->post(route('inventory.movements.store'), ['type' => 'salida_mp', 'id' => $material->id, 'quantity' => 1, 'destination_or_source' => 'Ext 1', 'movement_date' => $today]);
        $this->actingAs($operator)->post(route('inventory.movements.store'), ['type' => 'entrada_pt', 'id' => $product->id, 'quantity' => 1, 'destination_or_source' => 'L1', 'movement_date' => $today]);
        $this->actingAs($operator)->post(route('inventory.movements.store'), ['type' => 'salida_pt', 'id' => $product->id, 'quantity' => 1, 'destination_or_source' => 'Cliente', 'movement_date' => $today]);

        $this->assertSame(5, InventoryMovement::count());
        $this->assertSame(5, InventoryMovement::where('created_by', $operator->id)->count());

        // El kardex muestra quién registró cada movimiento
        $this->actingAs($operator)->get(route('inventory.movements.index'))->assertSee('Registró')->assertSee('Carlos Ruiz');
    }

    public function test_maintenance_and_its_oil_consumption_record_the_creator()
    {
        $tech = User::factory()->operador()->create(['name' => 'Ana Técnica']);
        $machine = Machine::factory()->create();
        $type = TypeMaterial::create(['name' => 'Lubricantes', 'slug' => 'lubricantes']);
        $oil = RawMaterial::factory()->create(['type_material_id' => $type->id, 'unidades' => 5, 'volumen_unitario' => 20, 'stock_total' => 100]);

        $this->actingAs($tech)->post(route('maintenances.store'), [
            'machine_id' => $machine->id, 'maintenance_date' => now()->toDateString(), 'type' => 'Preventivo',
            'description' => 'Cambio de aceite completo', 'cambio_de_aceite' => '1', 'raw_material_id' => $oil->id, 'unidades_aceite' => 1,
        ])->assertRedirect(route('maintenances.index'));

        $this->assertSame($tech->id, MachineMaintenance::sole()->created_by);
        $this->assertSame($tech->id, InventoryMovement::sole()->created_by);

        $this->actingAs($tech)->get(route('maintenances.index'))->assertSee('Registró')->assertSee('Ana Técnica');
    }

    public function test_catalog_records_creator()
    {
        $admin = User::factory()->create(['name' => 'Jefe Planta']);
        $type = TypeMaterial::factory()->create();

        $this->actingAs($admin)->post(route('raw-materials.store'), ['type_material_id' => $type->id, 'name' => 'Pigmento', 'volumen_unitario' => 25, 'unit_type' => 'kg', 'min_alert_unidades' => 2]);
        $this->actingAs($admin)->post(route('products.store'), ['name' => 'Funda', 'specification' => '32x65']);
        $this->actingAs($admin)->post(route('machines.store'), ['name' => 'EXT 99', 'brand' => 'X', 'status' => 'activa', 'maintenance_frequency_days' => 30, 'Oil_Change_frecuency_days' => 60]);
        $this->actingAs($admin)->post(route('type-materials.store'), ['name' => 'Empaques']);

        $this->assertSame($admin->id, RawMaterial::where('name', 'Pigmento')->value('created_by'));
        $this->assertSame($admin->id, Product::where('name', 'Funda')->value('created_by'));
        $this->assertSame($admin->id, Machine::where('name', 'EXT 99')->value('created_by'));
        $this->assertSame($admin->id, TypeMaterial::where('name', 'Empaques')->value('created_by'));

        $this->actingAs($admin)->get(route('raw-materials.edit', RawMaterial::where('name', 'Pigmento')->first()))->assertSee('Creada por Jefe Planta');
    }

    public function test_annulment_records_who_annulled()
    {
        $operator = User::factory()->operador()->create(['name' => 'Carlos']);
        $admin = User::factory()->create(['name' => 'Jefa Ana']);
        $product = Product::create(['name' => 'Funda', 'specification' => 'x']);

        $this->actingAs($operator)->post(route('inventory.movements.store'), ['type' => 'entrada_pt', 'id' => $product->id, 'quantity' => 3, 'destination_or_source' => 'L1', 'movement_date' => now()->toDateString()]);
        $movement = InventoryMovement::sole();

        $this->actingAs($admin)->post(route('inventory.movements.annul', $movement));

        $movement = InventoryMovement::withTrashed()->sole();
        $this->assertTrue($movement->trashed());
        $this->assertSame($operator->id, $movement->created_by);
        $this->assertSame($admin->id, $movement->annulled_by);

        $this->actingAs($admin)->get(route('inventory.movements.index', ['grupo' => 'anulados']))->assertSee('Anuló')->assertSee('Jefa Ana');
    }

    public function test_records_without_user_show_as_system_and_legacy_text_is_kept()
    {
        $product = Product::create(['name' => 'Funda', 'specification' => 'x']);
        $legacy = $product->movements()->create(['type' => 'entrada_pt', 'cantidad' => 1, 'destination_or_source' => 'L1', 'movement_date' => now()->toDateString(), 'responsible_user' => 'Supervisor viejo']);
        $system = $product->movements()->create(['type' => 'entrada_pt', 'cantidad' => 1, 'destination_or_source' => 'L1', 'movement_date' => now()->toDateString()]);

        $this->assertNull($legacy->created_by);
        $this->assertSame('Supervisor viejo', $legacy->registered_by);
        $this->assertSame('Sistema', $system->registered_by);
        $this->assertSame('Sistema', $product->creator->name);
    }

    public function test_deactivated_users_keep_their_name_on_records()
    {
        $operator = User::factory()->operador()->create(['name' => 'Ex Operario']);
        $admin = User::factory()->create();
        $product = Product::create(['name' => 'Funda', 'specification' => 'x']);
        $this->actingAs($operator)->post(route('inventory.movements.store'), ['type' => 'entrada_pt', 'id' => $product->id, 'quantity' => 1, 'destination_or_source' => 'L1', 'movement_date' => now()->toDateString()]);

        $operator->update(['is_active' => false]);

        $this->actingAs($admin)->get(route('inventory.movements.index'))->assertSee('Ex Operario');
    }
}
