<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\RawMaterial;
use App\Models\TypeMaterial; // Importamos el modelo de clasificaciones

class RawMaterialSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Asegurar o crear las clasificaciones dinámicas base en la planta
      $resina = TypeMaterial::firstOrCreate(['name' => 'Resinas de Extrusión'], ['slug' => 'resinas-de-extrusion']);
        $lubricante = TypeMaterial::firstOrCreate(['name' => 'Lubricantes y Químicos'], ['slug' => 'lubricantes-y-quimicos']);
        $consumible = TypeMaterial::firstOrCreate(['name' => 'Consumibles de Mantenimiento'], ['slug' => 'consumibles-de-mantenimiento']);
        // 2. Insertar los materiales asignando la FK correspondiente
        
        // Polietileno de Alta Densidad (Materia Prima Core)
        RawMaterial::create([
            'type_material_id' => $resina->id,
            'name' => 'Polietileno de Alta Densidad (HDPE)',
            'brand' => 'Esenttia',
            'volumen_unitario' => 25.00,
            'unit_type' => 'kg',
            'unidades' => 25,          // Arranca en cero, se alimenta del Kardex
            'stock_total' => 0.00,
            'min_alert_unidades' => 40, // Alerta si quedan menos de 40 bultos (1 tonelada)
        ]);

        // Insumo Líquido de Mantenimiento (Canecas de 20 Litros)
        RawMaterial::create([
            'type_material_id' => $lubricante->id,
            'name' => 'Aceite Hidráulico ISO 68',
            'brand' => 'Mobil',
            'volumen_unitario' => 20.00,
            'unit_type' => 'l',
            'unidades' => 1,          // Arranca en cero, se alimenta del Kardex
            'stock_total' => 0.00,
            'min_alert_unidades' => 3,  // Alerta si quedan 3 canecas o menos
        ]);

        // Consumible Químico en Mililitros (Latas / Envases de 500 ml)
        RawMaterial::create([
            'type_material_id' => $consumible->id,
            'name' => 'Aditivo Limpiador Líquido',
            'brand' => 'CRC',
            'volumen_unitario' => 500.00,
            'unit_type' => 'ml',      // Tu servicio lo convertirá a litros (0.5L) al ingresar
            'unidades' => 1,          // Corregido a cero para seguir tu regla del Kardex
            'stock_total' => 0.00,
            'min_alert_unidades' => 5,  // Alerta si quedan menos de 5 latas
        ]);
    }
}