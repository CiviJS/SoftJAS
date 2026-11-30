<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\RawMaterial;
use App\Models\TypeMaterial;

class RawMaterialSeeder extends Seeder
{
    public function run(): void
    {
        // Datos de demostración: solo sobre un catálogo vacío
        if (RawMaterial::withTrashed()->exists()) {
            return;
        }

        $resina = TypeMaterial::firstOrCreate(['name' => 'Resinas de Extrusión'], ['slug' => 'resinas-de-extrusion']);
        $lubricante = TypeMaterial::firstOrCreate(['name' => 'Lubricantes y Químicos'], ['slug' => 'lubricantes-de-mantenimiento']);
        $consumible = TypeMaterial::firstOrCreate(['name' => 'Consumibles de Mantenimiento'], ['slug' => 'consumibles-de-mantenimiento']);

        RawMaterial::create([
            'type_material_id' => $resina->id,
            'name' => 'Polietileno de Alta Densidad (HDPE)',
            'brand' => 'Esenttia',
            'volumen_unitario' => 25.00,
            'unit_type' => 'kg',
            'unidades' => 25,
            'stock_total' => 625.00, 
            'min_alert_unidades' => 40,
        ]);

        RawMaterial::create([
            'type_material_id' => $lubricante->id,
            'name' => 'Aceite Hidráulico ISO 68',
            'brand' => 'Mobil',
            'volumen_unitario' => 20.00,
            'unit_type' => 'l',
            'unidades' => 1,
            'stock_total' => 20.00,
            'min_alert_unidades' => 3,
        ]);

        RawMaterial::create([
            'type_material_id' => $consumible->id,
            'name' => 'Aditivo Limpiador Líquido',
            'brand' => 'CRC',
            'volumen_unitario' => 500.00,
            'unit_type' => 'ml',
            'unidades' => 1,
            'stock_total' => 500.00,
            'min_alert_unidades' => 5,
        ]);
    }
}