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

        $response = $this->actingAs($user)->get(route('raw-materials.index'));

        $response->assertStatus(200);
        $response->assertViewIs('raw_materials.index');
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
            'name' => 'Madera de Pino 2x4'
        ]);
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