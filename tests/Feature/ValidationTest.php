<?php

namespace Tests\Feature;

use App\Models\Machine;
use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\TypeMaterial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Reglas de cada FormRequest: lo inválido se rechaza con mensaje en español.
 */
class ValidationTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_messages_are_in_spanish_with_friendly_field_names()
    {
        $this->actingAs($this->user)->post(route('products.store'), [])
            ->assertSessionHasErrors(['name' => 'El campo nombre comercial es obligatorio.']);
    }

    public function test_login_validation()
    {
        $this->post(route('login'), ['email' => 'no-es-correo', 'password' => ''])
            ->assertSessionHasErrors(['email', 'password']);
    }

    public function test_raw_material_rules()
    {
        $deletedType = TypeMaterial::factory()->create();
        $deletedType->delete();

        $this->actingAs($this->user)->post(route('raw-materials.store'), [
            'type_material_id' => $deletedType->id,   // clasificación en papelera
            'name' => str_repeat('x', 256),
            'volumen_unitario' => 0,
            'unit_type' => 'galones',
            'min_alert_unidades' => -1,
        ])->assertSessionHasErrors(['type_material_id', 'name', 'volumen_unitario', 'unit_type', 'min_alert_unidades']);
    }

    public function test_entry_rules()
    {
        $deleted = RawMaterial::factory()->create();
        $deleted->delete();

        $this->actingAs($this->user)->post(route('raw-materials.store-entry'), [
            'raw_material_id' => $deleted->id,
            'quantity' => 1.5,
            'destination_or_source' => '',
            'movement_date' => now()->addDay()->toDateString(),
        ])->assertSessionHasErrors(['raw_material_id', 'quantity', 'destination_or_source', 'movement_date']);
    }

    public function test_disposal_rules()
    {
        $material = RawMaterial::factory()->create();

        $this->actingAs($this->user)->post(route('raw-materials.store-disposal'), [
            'raw_material_id' => $material->id,
            'quantity' => 0,
            'reason' => 'porque-si',
            'notes' => 'abc',
            'movement_date' => now()->addDay()->toDateString(),
        ])->assertSessionHasErrors(['quantity', 'reason', 'notes', 'movement_date']);
    }

    public function test_movement_rejects_entry_type_and_wrong_table_ids()
    {
        $material = RawMaterial::factory()->create();

        // entrada_mp tiene su propio formulario
        $this->actingAs($this->user)->post(route('inventory.movements.store'), [
            'type' => 'entrada_mp', 'id' => $material->id, 'quantity' => 1, 'destination_or_source' => 'X', 'movement_date' => now()->toDateString(),
        ])->assertSessionHasErrors('type');

        // Un id de materia prima no vale como producto
        Product::query()->delete();
        $this->actingAs($this->user)->post(route('inventory.movements.store'), [
            'type' => 'salida_pt', 'id' => $material->id, 'quantity' => 1, 'destination_or_source' => 'X', 'movement_date' => now()->toDateString(),
        ])->assertSessionHasErrors('id');
    }

    public function test_machine_rules()
    {
        $this->actingAs($this->user)->post(route('machines.store'), [
            'name' => '',
            'brand' => 'X',
            'type' => 'licuadora',
            'status' => 'rota',
            'maintenance_frequency_days' => 0,
            'Oil_Change_frecuency_days' => 4000,
            'screw_diameter_mm' => -5,
            'last_maintenance_at' => now()->addWeek()->toDateString(),
        ])->assertSessionHasErrors(['name', 'type', 'status', 'maintenance_frequency_days', 'Oil_Change_frecuency_days', 'screw_diameter_mm', 'last_maintenance_at']);
    }

    public function test_maintenance_rules()
    {
        $retired = Machine::factory()->create();
        $retired->delete();

        $this->actingAs($this->user)->post(route('maintenances.store'), [
            'machine_id' => $retired->id,
            'maintenance_date' => now()->addDay()->toDateString(),
            'type' => 'Magia',
            'cambio_de_aceite' => 'tal vez',
            'description' => 'corta',
        ])->assertSessionHasErrors(['machine_id', 'maintenance_date', 'type', 'cambio_de_aceite', 'description']);
    }

    public function test_type_material_name_must_be_unique_among_other_types()
    {
        TypeMaterial::create(['name' => 'Resinas']);
        $other = TypeMaterial::create(['name' => 'Aceites']);

        $this->actingAs($this->user)->post(route('type-materials.store'), ['name' => 'Resinas'])->assertSessionHasErrors('name');
        $this->actingAs($this->user)->put(route('type-materials.update', $other), ['name' => 'Resinas'])->assertSessionHasErrors('name');
    }

    public function test_failed_validation_keeps_old_input()
    {
        $this->actingAs($this->user)->from(route('products.create'))
            ->post(route('products.store'), ['name' => 'Funda azul', 'specification' => ''])
            ->assertRedirect(route('products.create'))
            ->assertSessionHasInput('name', 'Funda azul');
    }

    public function test_every_framework_validation_rule_has_a_spanish_message()
    {
        $flat = function (array $a, string $p = '') use (&$flat): array {
            $o = [];
            foreach ($a as $k => $v) {
                if (in_array($k, ['custom', 'attributes'], true)) {
                    continue;
                }
                $o += is_array($v) ? $flat($v, "$p$k.") : ["$p$k" => $v];
            }

            return $o;
        };

        $en = $flat(require base_path('vendor/laravel/framework/src/Illuminate/Translation/lang/en/validation.php'));
        $es = $flat(require lang_path('es/validation.php'));

        $this->assertSame([], array_keys(array_diff_key($en, $es)), 'Reglas sin traducir en lang/es/validation.php');
    }

    public function test_password_rules_show_spanish_messages_not_translation_keys()
    {
        $admin = User::factory()->superadmin()->create();

        $this->actingAs($admin)->from(route('users.create'))->post(route('users.store'), [
            'name' => 'Prueba',
            'email' => 'prueba@planta.com',
            'role' => User::OPERADOR,
            'password' => '12345678',
            'password_confirmation' => '12345678',
        ])->assertSessionHasErrors(['password' => 'La contraseña debe tener al menos una letra.']);

        $this->followRedirects($this->actingAs($admin)->from(route('users.create'))->post(route('users.store'), [
            'name' => 'Prueba',
            'email' => 'prueba@planta.com',
            'role' => User::OPERADOR,
            'password' => 'abcdefgh',
            'password_confirmation' => 'abcdefgh',
        ]))->assertSee('La contraseña debe tener al menos un número.')->assertDontSee('validation.');
    }
}
