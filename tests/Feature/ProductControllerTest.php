<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductControllerTest extends TestCase
{
    use RefreshDatabase;

  
    public function test_store_registers_new_product_in_catalog()
    {
        $user = User::factory()->create();

        $payload = [
            'name' => 'Estiba de Madera Estándar 1x1',
            'specification' => 'EST-MAD-01',
            'notes' => 'blablabla , bleble'
        ];

        $response = $this->actingAs($user)->post(route('products.store'), $payload);

        $response->assertRedirect(route('products.index'));
        $this->assertDatabaseHas('products', [
            'specification' => 'EST-MAD-01'
        ]);
    }
}