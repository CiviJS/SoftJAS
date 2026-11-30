<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Product;
use App\Models\RawMaterial;

class InventoryMovementSeeder extends Seeder
{
    public function run(): void
    {
        // Datos de demostración: solo sobre una base sin movimientos
        if (\App\Models\InventoryMovement::withTrashed()->exists()) {
            return;
        }

        $armenia = Product::where('name', 'Bultos de Armenia')->first();
        $polypack = Product::where('name', 'Polypack')->first();
        $hdpe = RawMaterial::where('name', 'Polietileno de Alta Densidad (HDPE)')->first();
        $aceite = RawMaterial::where('name', 'Aceite Hidráulico ISO 68')->first();

        // Movimientos Producto Terminado
        if ($armenia) {
            $armenia->movements()->create([
                'type' => 'salida_pt',
                'cantidad' => 322,
                'volumen_unitario' => 0.00,
                'destination_or_source' => 'Armenia',
                'responsible_user' => 'Jason',
                'movement_date' => '2026-06-10',
            ]);
        }

        // Movimientos Materia Prima
        if ($hdpe) {
            $hdpe->movements()->create([
                'type' => 'entrada_mp',
                'cantidad' => 20,
                'volumen_unitario' => 25.00,
                'destination_or_source' => 'Proveedor Esenttia',
                'responsible_user' => 'Supervisor de Planta',
                'movement_date' => '2026-06-12',
            ]);
        }

        if ($aceite) {
            $aceite->movements()->create([
                'type' => 'salida_mantenimiento',
                'cantidad' => 1,
                'volumen_unitario' => 5.00,
                'destination_or_source' => 'Extrusora #01',
                'responsible_user' => 'Mecánico de Turno',
                'movement_date' => '2026-06-13',
            ]);
        }
    }
}