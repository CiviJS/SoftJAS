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
        return [
            'name' => $this->faker->word(),
            'unidades' => $this->faker->numberBetween(10, 100),
            'stock_total' => $this->faker->randomFloat(2, 50, 500),
            'min_alert_unidades' => 15,
            'type_material_id' => TypeMaterial::factory(), 
            'unit_type' => $this->faker->randomElement(['kg', 'litros', 'unidades']),
        ];
    }
}