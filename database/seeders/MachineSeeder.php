<?php

namespace Database\Seeders;

use App\Models\Machine;
use Illuminate\Database\Seeder;

class MachineSeeder extends Seeder
{
    public function run(): void
    {
        // Datos de demostración: si ya hay máquinas no se tocan (nunca borrar equipos reales)
        if (Machine::withTrashed()->exists()) {
            $this->command?->info('MachineSeeder: ya existen máquinas, se omite.');
            return;
        }

        // 1. CREAR 22 MÁQUINAS ACTIVAS (Al día)
        Machine::factory()->count(22)->create([
            'status' => 'activa',
            'last_maintenance_at' => now()->subDays(rand(1, 20))->format('Y-m-d'),
            'last_OilChange_at'   => now()->subDays(rand(1, 20))->format('Y-m-d'),
        ]);

        // 2. CREAR 10 MÁQUINAS VENCIDAS (Para estresar los semáforos)
        Machine::factory()->count(10)->create([
            'status' => 'activa', // Siguen operando pero ya requieren mantenimiento urgente
            'last_maintenance_at' => now()->subMonths(rand(7, 10))->format('Y-m-d'),
            'last_OilChange_at'   => now()->subMonths(rand(7, 10))->format('Y-m-d'),
        ]);

        // 3. CREAR 3 MÁQUINAS EN MANTENIMIENTO (Paradas en taller)
        Machine::factory()->count(3)->create([
            'status' => 'mantenimiento',
            'last_maintenance_at' => now()->subMonths(rand(2, 4))->format('Y-m-d'),
            'last_OilChange_at'   => now()->subMonths(rand(2, 4))->format('Y-m-d'),
        ]);
    }
}