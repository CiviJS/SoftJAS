<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\InventoryMovement;
use App\Models\Product;

class InventoryMovementSeeder extends Seeder
{
    public function run(): void
    {
        // Obtener los productos correspondientes
        $armenia = Product::where('name', 'Bultos de Armenia')->first();
        $polypack = Product::where('name', 'Polypack')->first();

        if ($armenia) {
            InventoryMovement::create([
                'type' => 'salida_pt',
                'product_id' => $armenia->id,
                'raw_material_id' => null,
                'quantity_kg' => null,
                'quantity_bultos' => 322,
                'destination_or_source' => 'Armenia',
                'responsible_user' => 'Jason',
                'notes' => 'Despacho reportado en el consolidado del día',
                'movement_date' => '2026-06-10',
                'is_annuled' => false,
            ]);
        }

        if ($polypack) {
            InventoryMovement::create([
                'type' => 'salida_pt',
                'product_id' => $polypack->id,
                'raw_material_id' => null,
                'quantity_kg' => null,
                'quantity_bultos' => 197,
                'destination_or_source' => 'Cliente General',
                'responsible_user' => 'Jason',
                'notes' => 'Salida operativa de Polypack',
                'movement_date' => '2026-06-10',
                'is_annuled' => false,
            ]);
        }
    }
}