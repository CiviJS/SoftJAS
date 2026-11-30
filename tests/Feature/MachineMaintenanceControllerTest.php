<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Machine;
use App\Models\MachineMaintenance;
use App\Models\RawMaterial;
use App\Models\TypeMaterial;
use App\Models\InventoryMovement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MachineMaintenanceControllerTest extends TestCase
{
    use RefreshDatabase;

    private function oil(int $unidades = 5): RawMaterial
    {
        $type = TypeMaterial::create(['name' => 'Lubricantes y Químicos', 'slug' => 'lubricantes-y-quimicos']);

        return RawMaterial::create([
            'type_material_id' => $type->id,
            'name' => 'Aceite ISO 68',
            'volumen_unitario' => 20,
            'unit_type' => 'l',
            'unidades' => $unidades,
            'stock_total' => $unidades * 20,
            'min_alert_unidades' => 1,
        ]);
    }

    public function test_index_lists_maintenances()
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('maintenances.index'))->assertOk()->assertViewHas('maintenances');
    }

    public function test_create_view_has_machines_and_oil_materials()
    {
        $user = User::factory()->create();
        $oil = $this->oil();

        $response = $this->actingAs($user)->get(route('maintenances.create'));

        $response->assertStatus(200);
        $response->assertViewHas('machines');
        // El tipo "Lubricantes y Químicos" debe encontrarse buscando por "lubricantes"
        $response->assertViewHas('oils', fn ($oils) => $oils->contains('id', $oil->id));
    }


    public function test_store_adds_maintenance_log_to_machine()
    {
        $user = User::factory()->create();
        $machine = Machine::factory()->create();

        $payload = [
            'machine_id' => $machine->id,
            'maintenance_date' => now()->format('Y-m-d'),
            'type' => 'Preventivo',
            'description' => 'Ajuste general de poleas',
            'cambio_de_aceite' => false
        ];

        $response = $this->actingAs($user)->post(route('maintenances.store'), $payload);

        $response->assertRedirect(route('maintenances.index'));
        $this->assertDatabaseHas('machine_maintenances', [
            'machine_id' => $machine->id,
            'type' => 'Preventivo',
            'responsible' => $user->name,
        ]);
        $this->assertSame(now()->toDateString(), $machine->fresh()->last_maintenance_at->toDateString());
    }

    public function test_oil_change_discounts_stock_exactly_once()
    {
        $user = User::factory()->create();
        $machine = Machine::factory()->create();
        $oil = $this->oil(5);

        $response = $this->actingAs($user)->post(route('maintenances.store'), [
            'machine_id' => $machine->id,
            'maintenance_date' => now()->toDateString(),
            'type' => 'Preventivo',
            'description' => 'Cambio de aceite hidráulico completo',
            'cambio_de_aceite' => '1',
            'raw_material_id' => $oil->id,
            'unidades_aceite' => 2,
        ]);

        $response->assertRedirect(route('maintenances.index'));

        $oil->refresh();
        $this->assertSame(3, $oil->unidades);
        $this->assertEquals(60.0, (float) $oil->stock_total);

        $this->assertSame(1, InventoryMovement::where('type', 'salida_mantenimiento')->count());
        $this->assertSame(now()->toDateString(), $machine->fresh()->last_OilChange_at->toDateString());
        $this->assertDatabaseHas('maintenance_raw_material', ['raw_material_id' => $oil->id, 'cantidad_usada' => 2]);
    }

    public function test_oil_change_with_insufficient_stock_rolls_back_everything()
    {
        $user = User::factory()->create();
        $machine = Machine::factory()->create();
        $oil = $this->oil(1);

        $response = $this->actingAs($user)->post(route('maintenances.store'), [
            'machine_id' => $machine->id,
            'maintenance_date' => now()->toDateString(),
            'type' => 'Preventivo',
            'description' => 'Cambio de aceite hidráulico completo',
            'cambio_de_aceite' => '1',
            'raw_material_id' => $oil->id,
            'unidades_aceite' => 4,
        ]);

        $response->assertSessionHasErrors('error');
        $this->assertSame(0, MachineMaintenance::count());
        $this->assertSame(1, $oil->fresh()->unidades);
    }

    public function test_oil_fields_are_required_only_when_there_was_an_oil_change()
    {
        $user = User::factory()->create();
        $machine = Machine::factory()->create();

        $this->actingAs($user)->post(route('maintenances.store'), [
            'machine_id' => $machine->id,
            'maintenance_date' => now()->toDateString(),
            'type' => 'Preventivo',
            'description' => 'Cambio de aceite hidráulico completo',
            'cambio_de_aceite' => '1',
        ])->assertSessionHasErrors(['raw_material_id', 'unidades_aceite']);
    }
}
