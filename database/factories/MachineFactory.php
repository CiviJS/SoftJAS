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
            // Usamos el helper global fake() para asegurar que nunca sea null
            'name' => 'Máquina ' . fake()->bothify('##??') . ' ' . rand(100, 999),
            'model' => fake()->bothify('TSJ-##'),
            'brand' => fake()->randomElement($marcas),
            'type' => fake()->randomElement($tipos),
            
            // Atributos técnicos mecánicos
            'screw_diameter_mm' => fake()->randomElement([45.00, 60.00, 75.00, 90.00]),
            'screw_ratio' => fake()->randomElement(['28:1', '30:1', '33:1']),
            'maintenance_frequency_days' => fake()->randomElement([90, 180, 360]),
            
            // Fechas base por defecto
            'last_maintenance_at' => fake()->dateTimeBetween('-4 months', '-5 days')->format('Y-m-d'),
            'last_OilChange_at'   => fake()->dateTimeBetween('-4 months', '-5 days')->format('Y-m-d'),
            'status' => 'activa',
            
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
}