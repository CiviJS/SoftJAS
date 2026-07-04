<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\RawMaterial;

class InventoryMovementSeeder extends Seeder
{
    public function run(): void
    {
        $armenia = Product::where('name', 'Bultos de Armenia')->first();
        $polypack = Product::where('name', 'Polypack')->first();
        $hdpe = RawMaterial::where('name', 'Polietileno de Alta Densidad (HDPE)')->first();
        $aceiteHidraulico = RawMaterial::where('name', 'Aceite Hidráulico ISO 68')->first();

        // === SECCIÓN A: MOVIMIENTOS DE PRODUCTO TERMINADO ===

        if ($armenia) {
            $armenia->movements()->create([
                'type' => 'salida_pt',
                'cantidad' => 322,
                'volumen_unitario' => 0.00,
                'destination_or_source' => 'Armenia',
                'responsible_user' => 'Jason',
                'notes' => 'Despacho reportado en el consolidado del día',
                'movement_date' => '2026-06-10',
            ]);
        }

        if ($polypack) {
            $polypack->movements()->create([
                'type' => 'salida_pt',
                'cantidad' => 197,
                'volumen_unitario' => 0.00,
                'destination_or_source' => 'Cliente General',
                'responsible_user' => 'Jason',
                'notes' => 'Salida operativa de Polypack',
                'movement_date' => '2026-06-10',
            ]);
        }

        // === SECCIÓN B: HISTORIAL DE MATERIA PRIMA ===

        if ($hdpe) {
            $hdpe->movements()->create([
                'type' => 'entrada_mp',
                'cantidad' => 20,
                'volumen_unitario' => 25.00,
                'destination_or_source' => 'Proveedor Esenttia - Factura #9823',
                'responsible_user' => 'Supervisor de Planta',
                'notes' => 'Ingreso inicial de materia prima para extrusión',
                'movement_date' => '2026-06-12',
            ]);
        }

        if ($aceiteHidraulico) {
            // Entrada canecas
            $aceiteHidraulico->movements()->create([
                'type' => 'entrada_mp',
                'cantidad' => 3,
                'volumen_unitario' => 20.00,
                'destination_or_source' => 'Distribuidor Mobil S.A.',
                'responsible_user' => 'Supervisor de Planta',
                'notes' => 'Abastecimiento de lubricantes para stock de mantenimiento técnico',
                'movement_date' => '2026-06-12',
            ]);

            // Salida mantenimiento (Ojo: aquí la cantidad es 1 para el registro, volumen 5)
            $aceiteHidraulico->movements()->create([
                'type' => 'salida_mantenimiento',
                'cantidad' => 1, 
                'volumen_unitario' => 5.00,
                'destination_or_source' => 'Extrusora #01',
                'responsible_user' => 'Mecánico de Turno',
                'notes' => 'Cambio parcial de fluido hidráulico ISO 68 y limpieza de filtros',
                'movement_date' => '2026-06-13',
            ]);
        }
    }
}