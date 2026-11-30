<?php

namespace Tests\Feature;

use App\Models\InventoryMovement;
use App\Models\Machine;
use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UsersAndRolesTest extends TestCase
{
    use RefreshDatabase;

    // ─── Primer acceso ───

    public function test_first_access_creates_the_superuser_and_then_disappears()
    {
        $this->get(route('login'))->assertRedirect(route('setup'));
        $this->get(route('setup'))->assertOk()->assertSee('Crea la cuenta del superusuario');

        $this->post(route('setup'), [
            'name' => 'Laura Martínez',
            'email' => 'laura@planta.test',
            'password' => 'ClaveSegura2026',
            'password_confirmation' => 'ClaveSegura2026',
        ])->assertRedirect(route('dashboard'));

        $laura = User::sole();
        $this->assertSame(User::SUPERADMIN, $laura->role);
        $this->assertAuthenticatedAs($laura);
        $this->assertNotNull($laura->last_login_at);

        // Una vez configurado, la pantalla ya no existe
        auth()->logout();
        $this->get(route('setup'))->assertNotFound();
        $this->post(route('setup'), ['name' => 'X', 'email' => 'x@x.test', 'password' => 'ClaveSegura2026', 'password_confirmation' => 'ClaveSegura2026'])
            ->assertNotFound();
        $this->get(route('login'))->assertOk();
        $this->assertSame(1, User::count());
    }

    public function test_setup_requires_a_strong_password()
    {
        $this->post(route('setup'), ['name' => 'A', 'email' => 'a@a.test', 'password' => 'corta', 'password_confirmation' => 'corta'])
            ->assertSessionHasErrors('password');
        $this->assertSame(0, User::count());
    }

    public function test_seeded_admin_is_the_superuser_and_never_duplicated()
    {
        config(['app.admin.email' => 'jefe@planta.test', 'app.admin.password' => 'Clave12345']);
        $this->seed(\Database\Seeders\UserSeeder::class);
        $this->assertSame(User::SUPERADMIN, User::sole()->role);

        // Si ya existe un superusuario (p. ej. creado en el primer acceso) no se crea otro
        config(['app.admin.email' => 'otro@planta.test']);
        $this->seed(\Database\Seeders\UserSeeder::class);
        $this->assertSame(1, User::where('role', User::SUPERADMIN)->count());
    }

    // ─── Permisos por rol ───

    public function test_operator_can_operate_but_not_manage_catalog_annul_or_users()
    {
        $operator = User::factory()->operador()->create();
        $material = RawMaterial::factory()->create(['unidades' => 10, 'volumen_unitario' => 1, 'stock_total' => 10]);
        $machine = Machine::factory()->create();

        // Puede: operación diaria
        foreach ([route('dashboard'), route('raw-materials.index'), route('raw-materials.create-entry'), route('raw-materials.create-disposal'),
            route('products.index'), route('inventory.movements.index'), route('inventory.movements.create'),
            route('machines.index'), route('maintenances.index'), route('maintenances.create'), route('profile')] as $url) {
            $this->actingAs($operator)->get($url)->assertOk();
        }
        $this->actingAs($operator)->post(route('raw-materials.store-entry'), [
            'raw_material_id' => $material->id, 'quantity' => 2, 'destination_or_source' => 'Proveedor', 'movement_date' => now()->toDateString(),
        ])->assertRedirect(route('raw-materials.index'));
        $this->actingAs($operator)->patch(route('machines.status', $machine), ['status' => 'mantenimiento'])->assertRedirect();

        // No puede: catálogo, anular, usuarios
        foreach ([route('raw-materials.create'), route('raw-materials.edit', $material), route('products.create'),
            route('machines.create'), route('machines.edit', $machine), route('type-materials.index'),
            route('users.index'), route('users.roles'), route('users.create')] as $url) {
            $this->actingAs($operator)->get($url)->assertForbidden();
        }
        $this->actingAs($operator)->delete(route('raw-materials.delete', $material))->assertForbidden();
        $this->actingAs($operator)->delete(route('machines.destroy', $machine))->assertForbidden();
        $this->actingAs($operator)->post(route('inventory.movements.annul', InventoryMovement::first()))->assertForbidden();
        $this->assertFalse(InventoryMovement::first()->trashed());
    }

    public function test_operator_does_not_see_buttons_for_actions_they_cannot_do()
    {
        $operator = User::factory()->operador()->create();
        RawMaterial::factory()->create();
        $product = Product::create(['name' => 'P', 'specification' => 'x', 'stock_bultos' => 5]);
        $product->movements()->create(['type' => 'entrada_pt', 'cantidad' => 5, 'destination_or_source' => 'L1', 'movement_date' => now()->toDateString()]);

        $this->actingAs($operator)->get(route('raw-materials.index'))->assertDontSee('Nuevo material')->assertSee('Registrar ingreso');
        $this->actingAs($operator)->get(route('inventory.movements.index'))->assertDontSee('title="Anular"', false);
        $this->actingAs($operator)->get(route('dashboard'))->assertDontSee('Usuarios')->assertDontSee('Clasificaciones');
    }

    public function test_admin_manages_catalog_and_sees_users_but_cannot_create_them()
    {
        $admin = User::factory()->create(); // rol admin por defecto en la factory

        $this->actingAs($admin)->get(route('raw-materials.create'))->assertOk();
        $this->actingAs($admin)->get(route('users.index'))->assertOk()->assertDontSee('Nuevo usuario');
        $this->actingAs($admin)->get(route('users.roles'))->assertOk()->assertSee('Permisos por rol');
        $this->actingAs($admin)->get(route('users.create'))->assertForbidden();
        $this->actingAs($admin)->post(route('users.store'), [
            'name' => 'Intruso', 'email' => 'i@i.test', 'role' => 'admin', 'password' => 'Clave12345', 'password_confirmation' => 'Clave12345',
        ])->assertForbidden();
        $this->assertSame(1, User::count());
    }

    // ─── Administración de usuarios (superusuario) ───

    public function test_superuser_creates_admins_and_operators_but_never_another_superuser()
    {
        $super = User::factory()->superadmin()->create();

        $this->actingAs($super)->get(route('users.create'))->assertOk();
        $this->actingAs($super)->post(route('users.store'), [
            'name' => 'Carlos Ruiz', 'email' => 'carlos@planta.test', 'role' => 'operador',
            'password' => 'Temporal123', 'password_confirmation' => 'Temporal123',
        ])->assertRedirect(route('users.index'));

        $carlos = User::where('email', 'carlos@planta.test')->sole();
        $this->assertSame('operador', $carlos->role);
        $this->assertTrue(Hash::check('Temporal123', $carlos->password));

        $this->actingAs($super)->post(route('users.store'), [
            'name' => 'Otro jefe', 'email' => 'jefe2@planta.test', 'role' => 'superadmin',
            'password' => 'Temporal123', 'password_confirmation' => 'Temporal123',
        ])->assertSessionHasErrors('role');
        $this->assertSame(1, User::where('role', 'superadmin')->count());
    }

    public function test_superuser_edits_role_resets_password_and_deactivates()
    {
        $super = User::factory()->superadmin()->create();
        $carlos = User::factory()->operador()->create(['password' => 'Vieja12345']);

        $this->actingAs($super)->get(route('users.edit', $carlos))->assertOk();
        $this->actingAs($super)->put(route('users.update', $carlos), [
            'name' => 'Carlos Ruiz', 'email' => $carlos->email, 'role' => 'admin', 'is_active' => '1',
            'password' => '', 'password_confirmation' => '',
        ])->assertRedirect(route('users.index'));
        $this->assertSame('admin', $carlos->fresh()->role);
        $this->assertTrue(Hash::check('Vieja12345', $carlos->fresh()->password)); // vacía = no cambia

        $this->actingAs($super)->put(route('users.update', $carlos), [
            'name' => 'Carlos Ruiz', 'email' => $carlos->email, 'role' => 'admin', 'is_active' => '0',
            'password' => 'Nueva12345', 'password_confirmation' => 'Nueva12345',
        ]);
        $carlos->refresh();
        $this->assertFalse($carlos->is_active);
        $this->assertTrue(Hash::check('Nueva12345', $carlos->password));
    }

    public function test_superuser_cannot_be_demoted_or_deactivated()
    {
        $super = User::factory()->superadmin()->create();

        // El formulario del superusuario no envía is_active: sigue activo y conserva el rol
        $this->actingAs($super)->put(route('users.update', $super), [
            'name' => 'Nuevo nombre', 'email' => $super->email, 'role' => 'superadmin',
        ])->assertRedirect(route('users.index'));
        $this->assertTrue($super->fresh()->is_active);
        $this->assertSame('Nuevo nombre', $super->fresh()->name);

        $this->actingAs($super)->put(route('users.update', $super), ['name' => 'X', 'email' => $super->email, 'role' => 'operador'])
            ->assertSessionHasErrors('error');
        $this->actingAs($super)->put(route('users.update', $super), ['name' => 'X', 'email' => $super->email, 'role' => 'superadmin', 'is_active' => '0'])
            ->assertSessionHasErrors('error');

        $this->assertSame(User::SUPERADMIN, $super->fresh()->role);
        $this->assertTrue($super->fresh()->is_active);
    }

    public function test_users_list_filters_and_roles_page_render()
    {
        $super = User::factory()->superadmin()->create();
        User::factory()->operador()->count(2)->create();
        User::factory()->operador()->inactive()->create();

        $this->actingAs($super)->get(route('users.index'))->assertOk()->assertSee('Nuevo usuario');
        $this->assertSame(3, $this->actingAs($super)->get(route('users.index', ['rol' => 'operador']))->viewData('users')->total());
        $this->assertSame(1, $this->actingAs($super)->get(route('users.index', ['estado' => 'inactivos']))->viewData('users')->total());
        $this->actingAs($super)->get(route('users.roles'))->assertOk()->assertSee('Superusuario')->assertSee('Operario');
    }

    // ─── Cuentas desactivadas y Mi cuenta ───

    public function test_inactive_user_cannot_log_in_and_is_kicked_out_mid_session()
    {
        $user = User::factory()->inactive()->create(['password' => 'Clave12345']);

        $this->post(route('login'), ['email' => $user->email, 'password' => 'Clave12345'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_login_records_last_access()
    {
        $user = User::factory()->create(['password' => 'Clave12345']);

        $this->post(route('login'), ['email' => $user->email, 'password' => 'Clave12345'])->assertRedirect(route('dashboard'));
        $this->assertNotNull($user->fresh()->last_login_at);
    }

    public function test_any_user_changes_their_own_password()
    {
        $user = User::factory()->operador()->create(['password' => 'Vieja12345']);

        $this->actingAs($user)->put(route('profile.password'), [
            'current_password' => 'incorrecta', 'password' => 'Nueva12345', 'password_confirmation' => 'Nueva12345',
        ])->assertSessionHasErrors('current_password');

        $this->actingAs($user)->put(route('profile.password'), [
            'current_password' => 'Vieja12345', 'password' => 'Nueva12345', 'password_confirmation' => 'Nueva12345',
        ])->assertRedirect(route('profile'));

        $this->assertTrue(Hash::check('Nueva12345', $user->fresh()->password));
    }

    // ─── Modelo ───

    public function test_permission_matrix_and_helpers()
    {
        $super = new User(['role' => 'superadmin', 'is_active' => true, 'name' => 'Laura Martínez']);
        $admin = new User(['role' => 'admin', 'is_active' => true, 'name' => 'Ana']);
        $op = new User(['role' => 'operador', 'is_active' => true, 'name' => 'carlos ruiz']);
        $off = new User(['role' => 'admin', 'is_active' => false, 'name' => 'X']);

        $this->assertTrue($super->hasPermission('manage-users'));
        $this->assertFalse($admin->hasPermission('manage-users'));
        $this->assertTrue($admin->hasPermission('annul-movements'));
        $this->assertFalse($op->hasPermission('annul-movements'));
        $this->assertTrue($op->hasPermission('operate'));
        $this->assertFalse($off->hasPermission('operate'));     // desactivado = sin permisos
        $this->assertFalse($op->hasPermission('inventado'));

        $this->assertSame('LM', $super->initials);
        $this->assertSame('CR', $op->initials);
        $this->assertSame('Operario', $op->role_label);
        $this->assertTrue($super->isSuperAdmin());
    }
}
