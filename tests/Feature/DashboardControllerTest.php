<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\RawMaterial;
use App\Models\Machine;
use App\Models\MachineMaintenance;
use Illuminate\Foundation\Testing\RefreshDatabase;

use Tests\TestCase;

class DashboardControllerTest extends TestCase
{
    use RefreshDatabase;


    public function test_dashboard_loads_correctly_and_calculates_metrics()
    {
        $user = User::factory()->create();

        RawMaterial::factory()->create([
            'stock_total' => 150.50,
            'unidades' => 10,
            'min_alert_unidades' => 5
        ]);

        RawMaterial::factory()->create([
            'unidades' => 2,
            'min_alert_unidades' => 10
        ]);

      
        Machine::factory()->create(['status' => 'activa']);
        Machine::factory()->create(['status' => 'mantenimiento']);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertViewIs('dashboard');
        $response->assertViewHasAll([
            'mpStats',
            'criticalMaterials',
            'totalPtBultos',
            'totalMachines',
            'activeMachines',
            'maintenanceMachines',
            'inactiveMachines',
            'plantAvailability',
            'recentMovementsCount',
            'recentMaintenances',
            'maquinasVencidas',
            'maquinasProximas'
        ]);

        // Verificar que el material crítico fue detectado
        $criticals = $response->viewData('criticalMaterials');
        $this->assertCount(1, $criticals);

        // Los totales de materia prima se agrupan por unidad (no se mezclan kg con litros)
        $byUnit = $response->viewData('mpStatsByUnit');
        $this->assertSame(2, $byUnit->sum('referencias'));
    }

    public function test_monthly_flow_groups_movements_by_day_and_ignores_annulled()
    {
        $user = User::factory()->create();
        $product = \App\Models\Product::create(['name' => 'Funda', 'specification' => '32x65', 'stock_bultos' => 0]);
        $service = app(\App\Services\InventoryMovementService::class);

        $base = ['id' => $product->id, 'destination_or_source' => 'X'];
        $service->registerMovement($base + ['type' => 'entrada_pt', 'quantity' => 20, 'movement_date' => now()->toDateString()]);
        $service->registerMovement($base + ['type' => 'salida_pt', 'quantity' => 5, 'movement_date' => now()->toDateString()]);
        $annulled = $service->registerMovement($base + ['type' => 'entrada_pt', 'quantity' => 7, 'movement_date' => now()->subDays(3)->toDateString()]);
        $service->annulMovement($annulled);
        // Fuera de la ventana de 30 días
        $service->registerMovement($base + ['type' => 'entrada_pt', 'quantity' => 99, 'movement_date' => now()->subDays(40)->toDateString()]);

        $flow = $this->actingAs($user)->get(route('dashboard'))->viewData('monthlyFlow');

        $this->assertCount(30, $flow['days']);
        $this->assertSame(now()->toDateString(), end($flow['days'])['date']);
        $this->assertSame(['mp_in' => 0, 'mp_out' => 0, 'pt_in' => 20, 'pt_out' => 5], $flow['totals']);
    }
}