<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RawMaterialSeeder::class,
            ProductSeeder::class,
            MachineSeeder::class,
            InventoryMovementSeeder::class,
            TypeMaterialSeeder::class, // 1. Primero creamos los tipos (tabla independiente)
            RawMaterialSeeder::class,
        ]);
    }
}