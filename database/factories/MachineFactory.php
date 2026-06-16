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
        $ratios = ['28:1', '30:1', '33:1'];
        $letras = ['A', 'B', 'C', 'X', 'Y'];

        // Generamos un string aleatorio nativo para el nombre y modelo sin usar Faker
        $randomName = 'Maquina ' . rand(10, 99) . $letras[array_rand($letras)] . $letras[array_rand($letras)] . ' ' . rand(100, 999);
        $randomModel = 'TSJ-' . rand(10, 99);

        // Generar una fecha aleatoria nativa de hace unos meses
        $diasAleatorios = rand(5, 120);
        $fechaMantenimiento = date('Y-m-d', strtotime("-$diasAleatorios days"));

        return [
            'name' => $randomName,
            'model' => $randomModel,
            'brand' => $marcas[array_rand($marcas)],
            'type' => $tipos[array_rand($tipos)],
            
            // Atributos técnicos mecánicos
            'screw_diameter_mm' => $this->faker->randomElement ?? [45.00, 60.00, 75.00, 90.00][rand(0, 3)],
            'screw_ratio' => $ratios[array_rand($ratios)],
            'maintenance_frequency_days' => [90, 180, 360][rand(0, 2)],
            
            // Fechas base por defecto nativas
            'last_maintenance_at' => $fechaMantenimiento,
            'last_OilChange_at'   => $fechaMantenimiento,
            'status' => 'activa',
            
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
}