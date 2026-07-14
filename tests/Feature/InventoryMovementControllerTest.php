<?php

namespace Tests\Feature;

use App\Models\User;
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


    public function test_store_registers_movement_correctly()
    {
        // Puedes dejar esto activo para debuguear, o quitarlo una vez funcione
        $this->withoutExceptionHandling();

        $user = User::factory()->create();
        $material = RawMaterial::factory()->create(['unidades' => 10]);

        $payload = [
            'type' => 'salida_mp', 
            'id' => $material->id, 
            'quantity' => 5,
            'destination_or_source' => 'Proveedor Principal',
            'movement_date' => now()->format('Y-m-d'),
            'notes' => 'Ingreso de pruebas'
        ];

        $response = $this->actingAs($user)->post(route('inventory.movements.store'), $payload);

        $response->assertRedirect(route('inventory.movements.index'));
    }
}