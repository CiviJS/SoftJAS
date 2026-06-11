<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Machine;

class MachineSeeder extends Seeder
{
    public function run(): void
    {
        $machines = [
            [
                'name' => 'EXTRUSORA 1',
                'model' => 'TSJ-60',
                'screw_diameter_mm' => 60.00,
                'screw_ratio' => '28 : 1',
                'status' => 'activa',
            ],
            [
                'name' => 'EXTRUSORA 2',
                'model' => 'TSJ-75',
                'screw_diameter_mm' => 75.00,
                'screw_ratio' => '30 : 1',
                'status' => 'mantenimiento',
            ],
            [
                'name' => 'SELLADORA 1',
                'model' => 'SL-40',
                'screw_diameter_mm' => null,
                'screw_ratio' => null,
                'status' => 'activa',
            ],
            [
                'name' => 'COMPRESOR DE AIRE',
                'model' => 'CP-10',
                'screw_diameter_mm' => null,
                'screw_ratio' => null,
                'status' => 'inactiva',
            ],
        ];

        foreach ($machines as $machine) {
            Machine::create($machine);
        }
    }
}