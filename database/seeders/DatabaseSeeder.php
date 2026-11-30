<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * El orden importa: las clasificaciones deben existir antes que la materia prima,
     * y los materiales/productos antes que sus movimientos.
     */
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            TypeMaterialSeeder::class,
            RawMaterialSeeder::class,
            ProductSeeder::class,
            MachineSeeder::class,
            InventoryMovementSeeder::class,
            RecentMovementsSeeder::class,
        ]);
    }
}
