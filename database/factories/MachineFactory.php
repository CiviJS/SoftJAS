<?php

namespace Database\Factories;

use App\Models\Machine;
use Illuminate\Database\Eloquent\Factories\Factory;

class MachineFactory extends Factory
{
    protected $model = Machine::class;

    public function definition(): array
    {
        $marcas = ['Siemens', 'Caterpillar', 'Bosch', 'Schneider', 'Toshiba'];
        $tipos = ['extrusora', 'molino', 'mezcladora', 'sopladora'];

        return [
            'name' => $this->faker->unique()->bothify('Máquina ##??'),
            'model' => $this->faker->bothify('TSJ-##'),
            'brand' => $this->faker->randomElement($marcas),
            'type' => $this->faker->randomElement($tipos),
            
            // Atributos técnicos mecánicos (según tus comentarios)
            'screw_diameter_mm' => $this->faker->randomElement([45.00, 60.00, 75.00, 90.00]),
            'screw_ratio' => $this->faker->randomElement(['28:1', '30:1', '33:1']),
            'maintenance_frequency_days' => $this->faker->randomElement([90, 180, 360]),
            
            // Fechas base por defecto (el Seeder las sobrescribirá para los vencidos)
            'last_maintenance_at' => $this->faker->dateTimeBetween('-4 months', '-5 days')->format('Y-m-d'),
            'last_OilChange_at'   => $this->faker->dateTimeBetween('-4 months', '-5 days')->format('Y-m-d'),
            'status' => 'activa',
            
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
}