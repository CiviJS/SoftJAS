<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\TypeMaterial;

class TypeMaterialSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Definimos los tipos de materiales base para la planta de producción
        $categories = [
            [
                'name' => 'Resinas de Extrusión',
                'description' => 'Materias primas principales en pellets (HDPE, LDPE, PP) para los procesos de soplado y extrusión.',
            ],
            [
                'name' => 'Lubricantes y Químicos',
                'description' => 'Aceites hidráulicos, refrigerantes y fluidos mecánicos para el mantenimiento preventivo de las máquinas.',
            ],
            [
                'name' => 'Consumibles de Mantenimiento',
                'description' => 'Aditivos, limpiadores en aerosol, filtros y repuestos menores de stock rápido.',
            ],
            [
                'name' => 'Pigmentos y Masterbatch',
                'description' => 'Concentrados de color y aditivos químicos utilizados para dar propiedades específicas al plástico.',
            ],
            [
                'name' => 'Material de Empaque',
                'description' => 'Cajas, estibas, zunchos y film estirable para el embalaje del producto terminado.',
            ]
        ];

        foreach ($categories as $category) {
            TypeMaterial::firstOrCreate(
                ['name' => $category['name']],
                [
                    'description' => $category['description'],
                    'slug' => \Illuminate\Support\Str::slug($category['name']) // <--- Generar aquí
                ]
            );
        }
    }
}