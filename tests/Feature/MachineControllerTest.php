<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Machine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MachineControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_returns_machines_list()
    {
        $user = User::factory()->create();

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
            'model' => 'TSJ-60'
        ]);
    }
    public function test_change_status_updates_machine_status()
    {
        $user = User::factory()->create();
        $machine = Machine::factory()->create(['status' => 'activa']);

        // Ruta 'machines.status' definida en web.php
        $response = $this->actingAs($user)->patch(route('machines.status', $machine), [
            'status' => 'mantenimiento'
        ]);

        $response->assertRedirect(route('machines.index'));
        $this->assertDatabaseHas('machines', [
            'id' => $machine->id,
            'status' => 'mantenimiento'
        ]);
    }
}