<?php

namespace Tests\Feature;

use App\Models\TypeMaterial;
use App\Models\RawMaterial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;

class TypeMaterialControllerTest extends TestCase
{
    use RefreshDatabase; 


    public function test_index_returns_view_with_types_and_trashed_types()
    {
        $user = User::factory()->create();
  
        $activeType = TypeMaterial::factory()->create(['name' => 'Madera', 'slug' => 'Madera de arbol']);
        $trashedType = TypeMaterial::factory()->create(['name' => 'Lubricantes', 'slug' => 'lubricante durex']);
        $trashedType->delete(); 

    
        $response = $this->ActingAs($user)->get(route('type-materials.index'));

      
        $response->assertStatus(200);
        $response->assertViewIs('type_materials.index');
        $response->assertViewHas('types');
        $response->assertViewHas('trashedTypes');
    }


    public function test_store_saves_new_type_material_and_redirects()
    {
        $user = User::factory()->create();

        $data = [
            'name' => 'Metales',
        ];

        $response = $this->actingAs($user)->post(route('type-materials.store'), $data); 

        $response->assertRedirect(route('type-materials.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('type_materials', [
            'name' => 'Metales',
            'slug' => 'metales'
        ]);
    }


    public function test_store_fails_validation_if_name_is_missing()
    {
       $user = User::factory()->create();
        $response = $this->actingAs($user)->post(route('type-materials.store'), [
            'name' => '' 
        ]);

        $response->assertSessionHasErrors(['name']);
    }


    public function test_update_modifies_existing_type_material()
    {
        $user = User::factory()->create();

        $type = TypeMaterial::factory()->create(['name' => 'Old Name', 'slug' => 'old-name']);

        $response = $this->actingAs($user)->put(route('type-materials.update', $type->id), [
            'name' => 'New Name',
            'description' => 'Updated Description'
        ]);

        $response->assertRedirect(route('type-materials.index'));
        $this->assertDatabaseHas('type_materials', [
            'id' => $type->id,
            'name' => 'New Name',
            'slug' => 'new-name'
        ]);
    }


    public function test_destroy_moves_type_material_to_trash()
    {
        $user = User::factory()->create();
        $type = TypeMaterial::factory()->create();

        $response = $this->actingAs($user)->delete(route('type-materials.destroy', $type->id));

        $response->assertRedirect(route('type-materials.index'));
        $response->assertSessionHas('success');

        $this->assertSoftDeleted('type_materials', [
            'id' => $type->id
        ]);
    }


    public function test_restore_recovers_soft_deleted_type_material()
    {
        $user = User::factory()->create();
        $type = TypeMaterial::factory()->create();
        $type->delete();

        $response = $this->actingAs($user)->patch(route('type-materials.restore', $type->id));

        $response->assertRedirect(route('type-materials.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('type_materials', [
            'id' => $type->id,
            'deleted_at' => null
        ]);

    }
    

}