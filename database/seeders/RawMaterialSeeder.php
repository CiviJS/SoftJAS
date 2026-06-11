<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\RawMaterial;

class RawMaterialSeeder extends Seeder
{
    public function run(): void
    {
        $materials = [
            [
                'name' => 'Lineal (LLDPE)',
                'brand' => 'Esenttia',
                'stock_kg' => 5000.00,
                'stock_bultos' => 200, // Bultos de 25kg estándar
                'min_alert_bultos' => 40,
            ],
            [
                'name' => 'Alta Densidad (HDPE)',
                'brand' => 'Sabic',
                'stock_kg' => 2500.00,
                'stock_bultos' => 100,
                'min_alert_bultos' => 20,
            ],
            [
                'name' => 'Metaloceno',
                'brand' => 'Braskem',
                'stock_kg' => 1250.00,
                'stock_bultos' => 50,
                'min_alert_bultos' => 15,
            ],
            [
                'name' => 'Pigmento Verde',
                'brand' => 'Julian',
                'stock_kg' => 125.00,
                'stock_bultos' => 5,
                'min_alert_bultos' => 2,
            ],
            [
                'name' => 'Pigmento Azul',
                'brand' => 'Julian',
                'stock_kg' => 75.00,
                'stock_bultos' => 3,
                'min_alert_bultos' => 2,
            ],
        ];

        foreach ($materials as $material) {
            RawMaterial::create($material);
        }
    }
}