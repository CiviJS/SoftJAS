<?php

namespace Database\Factories;

use App\Models\Machine;
use Illuminate\Database\Eloquent\Factories\Factory;

class MachineFactory extends Factory
{
    protected $model = Machine::class;

    protected static $sequence = 1;

    public function definition(): array
    {
       
        $currentNumber = self::$sequence++;

        return [
            'name' => 'EXTRUSORA ' . $currentNumber,
            'model' => 'TSJ-60',
            'brand' => 'Schneider Electric',
            'type' => 'extrusora',
            'screw_diameter_mm' => 60.00,
            'screw_ratio' => '24:1',
            'maintenance_frequency_days' => 180,
            'Oil_Change_frecuency_days' => 180,
            'last_maintenance_at' => null,
            'last_OilChange_at' => null,
            'status' => 'activa',
        ];
    }

    public function enMantenimiento(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'mantenimiento',
        ]);
    }
}