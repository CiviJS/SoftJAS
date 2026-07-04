<?php

namespace Tests\Feature;

use App\Models\Machine;
use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\TypeMaterial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithoutMiddleware;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase, WithoutMiddleware;

    public function test_dashboard_displays_updated_material_and_machine_metrics(): void
    {
        $typeMaterial = TypeMaterial::create([
            'name' => 'Resina',
            'description' => 'Material base',
            'slug' => 'resina',
        ]);

        RawMaterial::create([
            'name' => 'Resina A',
            'brand' => 'Marca X',
            'type_material_id' => $typeMaterial->id,
            'unit_type' => 'kg',
            'volumen_unitario' => 1,
            'unidades' => 1,
            'stock_total' => 12.5,
            'min_alert_unidades' => 2,
        ]);

        Product::create([
            'name' => 'Producto A',
            'specification' => 'S1',
            'stock_bultos' => 8,
        ]);

        Machine::create([
            'name' => 'Extrusora 1',
            'model' => 'M1',
            'screw_diameter_mm' => 100,
            'screw_ratio' => 2.5,
            'status' => 'activa',
            'maintenance_frequency_days' => 30,
            'last_maintenance_at' => now()->subDays(10),
            'brand' => 'Brand',
        ]);

        $response = $this->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('Materia Prima Total');
        $response->assertSee('Producto Terminado');
        $response->assertSee('Disponibilidad Planta');
        $response->assertSee('Resina A');
    }
}
