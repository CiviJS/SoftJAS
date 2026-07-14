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
    }
}