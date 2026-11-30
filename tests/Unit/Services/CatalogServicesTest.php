<?php

namespace Tests\Unit\Services;

use App\Models\Machine;
use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\TypeMaterial;
use App\Services\MachineService;
use App\Services\ProductService;
use App\Services\RawMaterialService;
use App\Services\TypeMaterialService;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Servicios de catálogo: materia prima, clasificaciones, productos y máquinas.
 */
class CatalogServicesTest extends TestCase
{
    use RefreshDatabase;

    // ─── RawMaterialService ───

    public function test_materials_by_type_match_name_slug_and_prefix()
    {
        $service = app(RawMaterialService::class);
        $lub = TypeMaterial::create(['name' => 'Lubricantes y Químicos', 'slug' => 'lubricantes-y-quimicos']);
        $res = TypeMaterial::create(['name' => 'Resinas', 'slug' => 'resinas']);
        $oil = RawMaterial::factory()->create(['type_material_id' => $lub->id]);
        RawMaterial::factory()->create(['type_material_id' => $res->id]);

        $this->assertSame([$oil->id], $service->getMaterialsByType('lubricantes')->pluck('id')->all());
        $this->assertSame([$oil->id], $service->getMaterialsByType('Lubricantes y Químicos')->pluck('id')->all());
        $this->assertCount(0, $service->getMaterialsByType('empaques'));
    }

    public function test_update_material_never_touches_stock_directly()
    {
        $material = RawMaterial::factory()->create(['unidades' => 4, 'volumen_unitario' => 10, 'stock_total' => 40]);

        app(RawMaterialService::class)->updateMaterial($material, ['name' => 'Nuevo', 'unidades' => 999, 'stock_total' => 1]);

        $material->refresh();
        $this->assertSame('Nuevo', $material->name);
        $this->assertSame(4, $material->unidades);
        $this->assertEquals(40.0, (float) $material->stock_total);
    }

    public function test_create_material_starts_with_zero_stock()
    {
        $type = TypeMaterial::factory()->create();
        app(RawMaterialService::class)->createMaterial([
            'type_material_id' => $type->id, 'name' => 'Pigmento', 'volumen_unitario' => 25, 'unit_type' => 'kg',
        ]);

        $this->assertDatabaseHas('raw_materials', ['name' => 'Pigmento', 'unidades' => 0, 'min_alert_unidades' => 10]);
    }

    public function test_paginated_materials_filters_and_puts_critical_first()
    {
        $service = app(RawMaterialService::class);
        $type = TypeMaterial::factory()->create();
        RawMaterial::factory()->create(['name' => 'A estable', 'unidades' => 50, 'min_alert_unidades' => 5, 'brand' => 'Mobil']);
        RawMaterial::factory()->create(['name' => 'Z crítico', 'unidades' => 1, 'min_alert_unidades' => 5, 'type_material_id' => $type->id]);

        $this->assertSame('Z crítico', $service->getPaginated()->first()->name);
        $this->assertSame(1, $service->getPaginated(['estado' => 'criticos'])->total());
        $this->assertSame(1, $service->getPaginated(['estado' => 'estables'])->total());
        $this->assertSame(1, $service->getPaginated(['q' => 'mobil'])->total());
        $this->assertSame(1, $service->getPaginated(['tipo' => $type->id])->total());
        $this->assertSame(['total' => 2, 'criticos' => 1], $service->getSummary(['estado' => 'estables']));
    }

    public function test_delete_material_is_soft()
    {
        $material = RawMaterial::factory()->create();
        app(RawMaterialService::class)->deleteMaterial($material);

        $this->assertSoftDeleted('raw_materials', ['id' => $material->id]);
    }

    // ─── TypeMaterialService ───

    public function test_type_listing_counts_materials_and_update_regenerates_slug()
    {
        $service = app(TypeMaterialService::class);
        $type = $service->createType(['name' => 'Material de Empaque']);
        RawMaterial::factory()->count(2)->create(['type_material_id' => $type->id]);

        $this->assertSame('material-de-empaque', $type->slug);
        $this->assertSame(2, $service->getAllTypes()->firstWhere('id', $type->id)->raw_materials_count);

        $service->updateType($type, ['name' => 'Empaques']);
        $this->assertSame('empaques', $type->fresh()->slug);
    }

    public function test_type_with_only_deactivated_materials_can_go_to_trash()
    {
        $service = app(TypeMaterialService::class);
        $material = RawMaterial::factory()->create();
        $material->delete();

        $this->assertTrue($service->deleteType($material->typeMaterial));
        $this->assertCount(1, $service->getTrashedTypes());
    }

    public function test_type_delete_rules()
    {
        $service = app(TypeMaterialService::class);
        $material = RawMaterial::factory()->create();

        $this->assertThrows(fn () => $service->deleteType($material->typeMaterial), Exception::class);
        $this->assertThrows(fn () => $service->forceDeleteType($material->typeMaterial), Exception::class);
    }

    // ─── ProductService ───

    public function test_products_paginate_filter_and_summarize()
    {
        $service = app(ProductService::class);
        $service->createProduct(['name' => 'Funda azul', 'specification' => '32x65', 'notes' => 'nota']);
        Product::create(['name' => 'Polytubo', 'specification' => '40x100', 'stock_bultos' => 100]);

        $this->assertSame(2, $service->getPaginated()->total());
        $this->assertSame(1, $service->getPaginated(['estado' => 'bajo'])->total());
        $this->assertSame(1, $service->getPaginated(['q' => '40x100'])->total());
        $this->assertSame(['referencias' => 2, 'bultos' => 100, 'bajos' => 1], $service->getSummary());
        $this->assertDatabaseHas('products', ['name' => 'Funda azul', 'notes' => 'nota', 'stock_bultos' => 0]);
    }

    // ─── MachineService ───

    public function test_machine_counts_and_filters()
    {
        $service = app(MachineService::class);
        Machine::factory()->create(['status' => 'activa', 'last_maintenance_at' => now()->toDateString(), 'last_OilChange_at' => now()->toDateString()]);
        Machine::factory()->create(['status' => 'activa', 'last_maintenance_at' => null, 'brand' => 'Hyundai']);
        Machine::factory()->create(['status' => 'inactiva', 'last_maintenance_at' => now()->toDateString(), 'last_OilChange_at' => now()->toDateString()]);

        $counts = $service->getStatusCounts();
        $this->assertSame(['todas' => 3, 'activa' => 2, 'mantenimiento' => 0, 'inactiva' => 1, 'vencidas' => 1], $counts);

        $this->assertSame(1, $service->getPaginated(['alerta' => 'vencidas'])->total());
        $this->assertSame(1, $service->getPaginated(['estado' => 'inactiva'])->total());
        $this->assertSame(1, $service->getPaginated(['q' => 'hyundai'])->total());
        $this->assertSame(3, $service->getPaginated(['estado' => 'estado-inventado'])->total()); // filtro inválido se ignora
    }

    public function test_machine_status_update_rejects_invalid_values()
    {
        $service = app(MachineService::class);
        $machine = Machine::factory()->create(['status' => 'activa']);

        $service->updateStatus($machine, 'mantenimiento');
        $this->assertSame('mantenimiento', $machine->fresh()->status);

        $this->assertThrows(fn () => $service->updateStatus($machine, 'explotada'), Exception::class);
    }

    public function test_machine_create_defaults_and_deletes()
    {
        $service = app(MachineService::class);
        $machine = $service->createMachine([
            'name' => 'EXT 9', 'brand' => 'X', 'maintenance_frequency_days' => 30, 'Oil_Change_frecuency_days' => 60,
        ]);

        $this->assertSame('extrusora', $machine->type);
        $this->assertSame('activa', $machine->status);
        $this->assertSame($machine->id, $service->getMachineById($machine->id)->id);
        $this->assertCount(1, $service->getAllMachinesWithMaintenances());

        $service->deleteMachine($machine);
        $this->assertSoftDeleted('machines', ['id' => $machine->id]);

        $service->forceDeleteMachine($machine);
        $this->assertDatabaseMissing('machines', ['id' => $machine->id]);
    }
}
