<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Machine;
use App\Models\MachineMaintenance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MachineControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_returns_machines_list()
    {
        $user = User::factory()->create();
        Machine::factory()->count(2)->create();

        $response = $this->actingAs($user)->get(route('machines.index'));

        $response->assertStatus(200);
        $response->assertViewIs('machines.index');
    }

    public function test_store_creates_new_machine()
    {
        $user = User::factory()->create();

        $payload = [
            'name' => 'Cortadora Láser CNC',
            'brand' => 'CNC Brand',
            'type' => 'molino',
            'status' => 'activa',
            'maintenance_frequency_days' => 30,
            'Oil_Change_frecuency_days' => 90,
            'model' => 'TSJ-60',
        ];

        $response = $this->actingAs($user)->post(route('machines.store'), $payload);

        $response->assertRedirect(route('machines.index'));

        $this->assertDatabaseHas('machines', [
            'name' => 'Cortadora Láser CNC',
            'brand' => 'CNC Brand',
            'model' => 'TSJ-60',
            'type' => 'molino',
        ]);
    }

    public function test_update_persists_type_and_specs()
    {
        $user = User::factory()->create();
        $machine = Machine::factory()->create(['type' => 'extrusora']);

        $this->actingAs($user)->put(route('machines.update', $machine), [
            'name' => $machine->name,
            'brand' => 'Hyundai',
            'type' => 'sopladora',
            'status' => 'inactiva',
            'maintenance_frequency_days' => 90,
            'Oil_Change_frecuency_days' => 120,
        ])->assertRedirect(route('machines.index'));

        $machine->refresh();
        $this->assertSame('sopladora', $machine->type);
        $this->assertSame('inactiva', $machine->status);
    }

    public function test_edit_shows_maintenance_log()
    {
        $user = User::factory()->create();
        $machine = Machine::factory()->create();
        MachineMaintenance::create([
            'machine_id' => $machine->id,
            'maintenance_date' => now()->toDateString(),
            'type' => 'Correctivo',
            'description' => 'Cambio de banda de transmisión',
        ]);

        $this->actingAs($user)->get(route('machines.edit', $machine))
            ->assertOk()
            ->assertSee('Cambio de banda de transmisión');
    }

    public function test_change_status_updates_machine_status()
    {
        $user = User::factory()->create();
        $machine = Machine::factory()->create(['status' => 'activa']);

        $response = $this->actingAs($user)->patch(route('machines.status', $machine), [
            'status' => 'mantenimiento'
        ]);

        $response->assertRedirect(route('machines.index'));
        $this->assertDatabaseHas('machines', [
            'id' => $machine->id,
            'status' => 'mantenimiento'
        ]);
    }

    public function test_change_status_rejects_invalid_values()
    {
        $user = User::factory()->create();
        $machine = Machine::factory()->create(['status' => 'activa']);

        $this->actingAs($user)->patch(route('machines.status', $machine), ['status' => 'rota'])
            ->assertSessionHasErrors('status');

        $this->assertSame('activa', $machine->fresh()->status);
    }

    public function test_destroy_soft_deletes_machine()
    {
        $user = User::factory()->create();
        $machine = Machine::factory()->create();

        $this->actingAs($user)->delete(route('machines.destroy', $machine))
            ->assertRedirect(route('machines.index'))
            ->assertSessionHas('success');

        $this->assertSoftDeleted('machines', ['id' => $machine->id]);
    }
}
