<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Machine;
use App\Models\RawMaterial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MachineMaintenanceControllerTest extends TestCase
{
    use RefreshDatabase;


    public function test_create_view_has_machines_and_oil_materials()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('maintenances.create'));

        $response->assertStatus(200);
        $response->assertViewHas('machines');
        $response->assertViewHas('oils');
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
            'type' => 'Preventivo'
        ]);
    }
}