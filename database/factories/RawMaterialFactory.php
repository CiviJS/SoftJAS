<?php

namespace Database\Factories;

use App\Models\RawMaterial;
use App\Models\TypeMaterial;
use Illuminate\Database\Eloquent\Factories\Factory;

class RawMaterialFactory extends Factory
{
    protected $model = RawMaterial::class;

    public function definition(): array
    {
        $unidades = $this->faker->numberBetween(10, 100);
        $volumen = $this->faker->randomElement([1, 5, 20, 25]);

        return [
            'name' => $this->faker->unique()->words(2, true),
            'brand' => $this->faker->company(),
            'unidades' => $unidades,
            'volumen_unitario' => $volumen,
            // Convención del sistema: stock_total = unidades * volumen_unitario (misma unidad)
            'stock_total' => $unidades * $volumen,
            'min_alert_unidades' => 15,
            'type_material_id' => TypeMaterial::factory(),
            'unit_type' => $this->faker->randomElement(['kg', 'l', 'ml']),
        ];
    }
}
