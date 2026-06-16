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

        // Solución definitiva para producción/Render:
        // Si por alguna razón el framework no inyectó el objeto en $this->faker,
        // lo creamos usando el generador nativo de Faker que Laravel trae en su vendor.
        $fakerGenerator = $this->faker ?? \Faker\Factory::create();

        return [
            // Usamos la variable $fakerGenerator que es imposible que sea null o falle
            'name' => 'Maquina ' . $fakerGenerator->bothify('##??') . ' ' . rand(100, 999),
            'model' => $fakerGenerator->bothify('TSJ-##'),
            'brand' => $fakerGenerator->randomElement($marcas),
            'type' => $fakerGenerator->randomElement($tipos),
            
            // Atributos técnicos mecánicos
            'screw_diameter_mm' => $fakerGenerator->randomElement([45.00, 60.00, 75.00, 90.00]),
            'screw_ratio' => $fakerGenerator->randomElement(['28:1', '30:1', '33:1']),
            'maintenance_frequency_days' => $fakerGenerator->randomElement([90, 180, 360]),
            
            // Fechas base por defecto
            'last_maintenance_at' => $fakerGenerator->dateTimeBetween('-4 months', '-5 days')->format('Y-m-d'),
            'last_OilChange_at'   => $fakerGenerator->dateTimeBetween('-4 months', '-5 days')->format('Y-m-d'),
            'status' => 'activa',
            
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
}