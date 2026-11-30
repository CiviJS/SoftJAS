<?php

namespace Tests\Feature;

use App\Models\InventoryMovement;
use App\Models\Machine;
use App\Models\MachineImage;
use App\Models\MachineMaintenance;
use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\TypeMaterial;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Todas las páginas cargan (200) con datos reales de demostración y con la base vacía.
 * Detecta errores de Blade, variables faltantes o relaciones nulas en cualquier vista.
 */
class ViewsRenderTest extends TestCase
{
    use RefreshDatabase;

    private function pages(): array
    {
        $machine = Machine::first();
        $material = RawMaterial::first();
        $type = TypeMaterial::first();

        return array_filter([
            'dashboard' => route('dashboard'),
            'materia prima' => route('raw-materials.index'),
            'nuevo material' => route('raw-materials.create'),
            'ingreso' => route('raw-materials.create-entry'),
            'desecho' => route('raw-materials.create-disposal'),
            'editar material' => $material ? route('raw-materials.edit', $material) : null,
            'clasificaciones' => route('type-materials.index'),
            'editar clasificación' => $type ? route('type-materials.edit', $type) : null,
            'productos' => route('products.index'),
            'nuevo producto' => route('products.create'),
            'kardex' => route('inventory.movements.index'),
            'nuevo movimiento' => route('inventory.movements.create'),
            'máquinas' => route('machines.index'),
            'nueva máquina' => route('machines.create'),
            'editar máquina' => $machine ? route('machines.edit', $machine) : null,
            'mantenimientos' => route('maintenances.index'),
            'nuevo mantenimiento' => route('maintenances.create'),
        ]);
    }

    public function test_every_page_renders_with_demo_data()
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::first();

        // Casos borde: movimiento anulado, desecho con motivo, máquina con foto, mantenimiento de máquina retirada
        $material = RawMaterial::first();
        $material->movements()->create(['type' => 'desecho_mp', 'reason' => 'vencido', 'cantidad' => 1, 'destination_or_source' => 'Desecho', 'movement_date' => now()->toDateString(), 'notes' => 'Lote vencido']);
        InventoryMovement::latest('id')->first()->delete();
        MachineImage::create(['machine_id' => Machine::first()->id, 'data' => base64_encode('x'), 'width' => 960, 'height' => 600, 'bytes' => 1, 'hash' => 'h']);
        $retired = Machine::factory()->create();
        MachineMaintenance::create(['machine_id' => $retired->id, 'maintenance_date' => now()->toDateString(), 'type' => 'Correctivo', 'description' => 'Reparación antes del retiro']);
        $retired->delete();

        foreach ($this->pages() as $name => $url) {
            $this->actingAs($user)->get($url)->assertOk();
        }
    }

    public function test_every_page_renders_with_an_empty_database()
    {
        $user = User::factory()->create();

        foreach ($this->pages() as $name => $url) {
            $this->actingAs($user)->get($url)->assertOk();
        }
    }

    public function test_second_pages_and_filtered_pages_render()
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::first();

        foreach ([
            route('machines.index', ['page' => 2]),
            route('machines.index', ['page' => 3, 'estado' => 'activa']),
            route('inventory.movements.index', ['page' => 2]),
            route('inventory.movements.index', ['grupo' => 'anulados']),
            route('inventory.movements.index', ['material' => RawMaterial::first()->id]),
            route('raw-materials.index', ['estado' => 'criticos']),
            route('maintenances.index', ['maquina' => Machine::first()->id]),
            route('inventory.movements.create', ['tipo' => 'entrada_pt', 'producto' => Product::first()->id]),
            route('raw-materials.create-entry', ['material' => RawMaterial::first()->id]),
        ] as $url) {
            $this->actingAs($user)->get($url)->assertOk();
        }

        // Paginación propia: número de página actual marcado y enlaces conservando filtros
        $this->actingAs($user)->get(route('machines.index', ['estado' => 'activa']))
            ->assertSee('aria-current="page"', false)
            ->assertSee('estado=activa&amp;page=2', false);
    }

    public function test_invalid_filters_are_rejected_not_crashing()
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('inventory.movements.index', ['grupo' => 'todo-mal']))->assertRedirect();
        $this->actingAs($user)->get(route('inventory.movements.index', ['desde' => '2026-11-30', 'hasta' => '2026-01-01']))->assertRedirect();
        $this->actingAs($user)->get(route('machines.index', ['estado' => 'rota']))->assertRedirect();
    }

    public function test_dashboard_chart_and_layout_essentials()
    {
        $this->actingAs(User::factory()->create())->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Movimiento de inventario', false)
            ->assertSee('flowChart(', false)
            ->assertSee('Saltar al contenido')
            ->assertSee('aria-current="page"', false)
            ->assertDontSee('cdn.jsdelivr.net')
            ->assertDontSee('unpkg.com');
    }

    public function test_health_endpoint_and_login_page()
    {
        $this->get('/up')->assertOk();
        User::factory()->create();
        $this->get(route('login'))->assertOk()->assertSee('Ingresar')->assertDontSee('TERMINAL ID');
    }

    public function test_authenticated_users_are_redirected_away_from_login()
    {
        $this->actingAs(User::factory()->create())->get(route('login'))->assertRedirect();
    }

    public function test_machine_image_404_when_missing()
    {
        $machine = Machine::factory()->create();

        $this->actingAs(User::factory()->create())->get(route('machines.image', $machine))->assertNotFound();
    }
}
