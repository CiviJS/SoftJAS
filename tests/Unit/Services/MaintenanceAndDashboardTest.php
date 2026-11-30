<?php

namespace Tests\Unit\Services;

use App\Events\OilWasChanged;
use App\Listeners\UpdateMachineLastMaintenance;
use App\Models\InventoryMovement;
use App\Models\Machine;
use App\Models\MachineMaintenance;
use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\TypeMaterial;
use App\Services\DashboardService;
use App\Services\MaintenanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MaintenanceAndDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function oil(int $unidades = 5): RawMaterial
    {
        $type = TypeMaterial::create(['name' => 'Lubricantes', 'slug' => 'lubricantes']);

        return RawMaterial::factory()->create([
            'type_material_id' => $type->id, 'unidades' => $unidades, 'volumen_unitario' => 20, 'stock_total' => $unidades * 20,
        ]);
    }

    private function maintenance(Machine $machine, array $data = []): MachineMaintenance
    {
        return app(MaintenanceService::class)->createMaintenance(array_merge([
            'machine_id' => $machine->id,
            'maintenance_date' => now()->toDateString(),
            'type' => 'Preventivo',
            'description' => 'Rutina general de prueba',
            'cambio_de_aceite' => false,
        ], $data));
    }

    // ─── MaintenanceService ───

    public function test_preventive_maintenance_reactivates_machine_and_resets_cycle()
    {
        $machine = Machine::factory()->create(['status' => 'mantenimiento', 'last_maintenance_at' => null]);

        $this->maintenance($machine);

        $machine->refresh();
        $this->assertSame('activa', $machine->status);
        $this->assertSame(now()->toDateString(), $machine->last_maintenance_at->toDateString());
    }

    public function test_type_other_does_not_touch_machine_status_or_cycle()
    {
        $machine = Machine::factory()->create(['status' => 'inactiva', 'last_maintenance_at' => null]);

        $maintenance = $this->maintenance($machine, ['type' => 'Otro', 'responsible' => null]);

        $machine->refresh();
        $this->assertSame('inactiva', $machine->status);
        $this->assertNull($machine->last_maintenance_at);
        $this->assertSame('Técnico de Planta', $maintenance->responsible);
    }

    public function test_history_filters_and_type_counts()
    {
        $a = Machine::factory()->create();
        $b = Machine::factory()->create();
        $this->maintenance($a);
        $this->maintenance($a, ['type' => 'Correctivo', 'description' => 'Cambio de banda rota']);
        $this->maintenance($b, ['type' => 'Calibracion']);

        $service = app(MaintenanceService::class);
        $this->assertSame(2, $service->getHistory(['maquina' => $a->id])->total());
        $this->assertSame(1, $service->getHistory(['tipo' => 'Calibracion'])->total());
        $this->assertSame(1, $service->getHistory(['q' => 'banda'])->total());
        $this->assertEquals(['todos' => 3, 'Calibracion' => 1, 'Correctivo' => 1, 'Preventivo' => 1], $service->getTypeCounts());
        $this->assertSame(2, $service->getTypeCounts(['maquina' => $a->id])['todos']);
    }

    // ─── Evento / listener ───

    public function test_listener_without_material_only_updates_oil_date()
    {
        $machine = Machine::factory()->create(['last_OilChange_at' => null]);
        $maintenance = MachineMaintenance::create([
            'machine_id' => $machine->id, 'maintenance_date' => '2026-11-20', 'type' => 'Otro', 'description' => 'Cambio de aceite sin inventario',
        ]);

        app(UpdateMachineLastMaintenance::class)->handle(new OilWasChanged($maintenance, null, 1));

        $this->assertSame('2026-11-20', $machine->fresh()->last_OilChange_at->toDateString());
        $this->assertSame(0, InventoryMovement::count());
    }

    public function test_oil_change_event_registers_a_single_maintenance_outflow()
    {
        $machine = Machine::factory()->create();
        $oil = $this->oil(5);

        $maintenance = $this->maintenance($machine, ['cambio_de_aceite' => true, 'raw_material_id' => $oil->id, 'unidades_aceite' => 2, 'responsible' => 'Ana']);

        $movement = InventoryMovement::sole();
        $this->assertSame('salida_mantenimiento', $movement->type);
        $this->assertSame($machine->name, $movement->destination_or_source);
        $this->assertSame('Ana', $movement->responsible_user);
        $this->assertStringContainsString((string) $maintenance->id, $movement->notes);
        $this->assertSame(3, $oil->fresh()->unidades);
    }

    // ─── Observer ───

    public function test_deleting_a_maintenance_recalculates_last_oil_change()
    {
        $machine = Machine::factory()->create();
        $oil = $this->oil(10);

        $this->maintenance($machine, ['maintenance_date' => '2026-10-01', 'cambio_de_aceite' => true, 'raw_material_id' => $oil->id, 'unidades_aceite' => 1]);
        $latest = $this->maintenance($machine, ['maintenance_date' => '2026-11-15', 'cambio_de_aceite' => true, 'raw_material_id' => $oil->id, 'unidades_aceite' => 1]);
        $this->assertSame('2026-11-15', $machine->fresh()->last_OilChange_at->toDateString());

        $latest->delete();
        $this->assertSame('2026-10-01', $machine->fresh()->last_OilChange_at->toDateString());
    }

    public function test_deleting_the_only_oil_change_clears_the_date()
    {
        $machine = Machine::factory()->create();
        $only = $this->maintenance($machine, ['cambio_de_aceite' => true, 'raw_material_id' => $this->oil()->id, 'unidades_aceite' => 1]);

        $only->delete();

        $this->assertNull($machine->fresh()->last_OilChange_at);
    }

    // ─── DashboardService ───

    public function test_dashboard_metrics()
    {
        $this->travelTo(now()->setDate(2026, 11, 30));

        RawMaterial::factory()->create(['unit_type' => 'kg', 'stock_total' => 100, 'unidades' => 4, 'min_alert_unidades' => 1]);
        RawMaterial::factory()->create(['unit_type' => 'kg', 'stock_total' => 50, 'unidades' => 2, 'min_alert_unidades' => 1]);
        RawMaterial::factory()->create(['unit_type' => 'l', 'stock_total' => 20, 'unidades' => 1, 'min_alert_unidades' => 5]);
        Product::create(['name' => 'A', 'specification' => 'x', 'stock_bultos' => 30]);
        Product::create(['name' => 'B', 'specification' => 'y', 'stock_bultos' => 12]);

        // Activas: una vencida hace 40 días, otra vencida sin historial, una próxima en 5 días, una al día
        Machine::factory()->create(['status' => 'activa', 'maintenance_frequency_days' => 30, 'last_maintenance_at' => '2026-09-21']);
        Machine::factory()->create(['status' => 'activa', 'last_maintenance_at' => null]);
        Machine::factory()->create(['status' => 'activa', 'maintenance_frequency_days' => 30, 'last_maintenance_at' => '2026-11-05']);
        Machine::factory()->create(['status' => 'activa', 'maintenance_frequency_days' => 30, 'last_maintenance_at' => '2026-11-29']);
        // Inactiva vencida: NO debe aparecer en alertas
        Machine::factory()->create(['status' => 'inactiva', 'maintenance_frequency_days' => 30, 'last_maintenance_at' => '2026-01-01']);

        $m = app(DashboardService::class)->getMetrics();

        $byUnit = $m['mpStatsByUnit']->keyBy('unit_type');
        $this->assertEquals(150.0, (float) $byUnit['kg']->total_neto);
        $this->assertSame(2, (int) $byUnit['kg']->referencias);
        $this->assertEquals(20.0, (float) $byUnit['l']->total_neto);

        $this->assertCount(1, $m['criticalMaterials']);
        $this->assertSame(42, $m['totalPtBultos']);
        $this->assertSame(5, $m['totalMachines']);
        $this->assertSame(80.0, $m['plantAvailability']);
        $this->assertSame(1, $m['inactiveMachines']);

        $this->assertCount(2, $m['maquinasVencidas']);
        $this->assertNull($m['maquinasVencidas']->first()->days_until_next_maintenance); // sin historial primero
        $this->assertCount(1, $m['maquinasProximas']);
        $this->assertSame(5, $m['maquinasProximas']->first()->days_until_next_maintenance);
    }

    public function test_dashboard_with_no_machines_has_zero_availability()
    {
        $m = app(DashboardService::class)->getMetrics();

        $this->assertSame(0, $m['plantAvailability']);
        $this->assertSame(0, $m['totalPtBultos']);
        $this->assertCount(30, $m['monthlyFlow']['days']);
    }

    public function test_monthly_flow_buckets_every_movement_type()
    {
        $material = RawMaterial::factory()->create(['unidades' => 100, 'volumen_unitario' => 1, 'stock_total' => 100]);
        $product = Product::create(['name' => 'P', 'specification' => 'x', 'stock_bultos' => 100]);
        $today = now()->toDateString();
        foreach ([
            [$material, 'entrada_mp', 5], [$material, 'salida_mp', 2], [$material, 'salida_mantenimiento', 1], [$material, 'desecho_mp', 3],
            [$product, 'entrada_pt', 7], [$product, 'salida_pt', 4],
        ] as [$item, $type, $qty]) {
            $item->movements()->create(['type' => $type, 'cantidad' => $qty, 'destination_or_source' => 'X', 'movement_date' => $today]);
        }

        $flow = app(DashboardService::class)->getMonthlyFlow();

        $this->assertSame(['mp_in' => 5, 'mp_out' => 6, 'pt_in' => 7, 'pt_out' => 4], $flow['totals']);
        $this->assertSame($flow['totals'], array_diff_key(end($flow['days']), ['date' => 1]));
    }
}
