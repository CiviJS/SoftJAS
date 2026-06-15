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
        // 1. Obtener los Productos Terminados correspondientes (con fallback)
        $armenia = Product::where('name', 'Bultos de Armenia')->first() ?? Product::first();
        $polypack = Product::where('name', 'Polypack')->first() ?? Product::latest()->first();

        // 2. Obtener las Materias Primas / Consumibles correspondientes
        $hdpe = RawMaterial::where('name', 'Polietileno de Alta Densidad (HDPE)')->first();
        $aceiteHidraulico = RawMaterial::where('name', 'Aceite Hidráulico ISO 68')->first();

        // === SECCIÓN A: MOVIMIENTOS DE PRODUCTO TERMINADO ===

        if ($armenia) {
            InventoryMovement::create([
                'type' => 'salida_pt',
                'product_id' => $armenia->id,
                'raw_material_id' => null,
                'cantidad' => 322, // 322 bultos físicos despachados
                'volumen_unitario' => 0.00,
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
                'cantidad' => 197, // 197 bultos de Polypack
                'volumen_unitario' => 0.00,
                'destination_or_source' => 'Cliente General',
                'responsible_user' => 'Jason',
                'notes' => 'Salida operativa de Polypack',
                'movement_date' => '2026-06-10',
                'is_annuled' => false,
            ]);
        }

        // === SECCIÓN B: HISTORIAL DE MATERIA PRIMA ===

        // Entrada física de Resina HDPE a Bodega (20 bultos de 25kg)
        if ($hdpe) {
            InventoryMovement::create([
                'type' => 'entrada_mp',
                'product_id' => null,
                'raw_material_id' => $hdpe->id,
                'cantidad' => 20, // 20 bultos físicos
                'volumen_unitario' => 25.00, // Cada bulto pesa 25 kg
                'destination_or_source' => 'Proveedor Esenttia - Factura #9823',
                'responsible_user' => 'Supervisor de Planta',
                'notes' => 'Ingreso inicial de materia prima para extrusión',
                'movement_date' => '2026-06-12',
                'is_annuled' => false,
            ]);
        }

        // Entrada física de 3 Canecas de Aceite Hidráulico Mobil (3 de 20L)
        if ($aceiteHidraulico) {
            InventoryMovement::create([
                'type' => 'entrada_mp',
                'product_id' => null,
                'raw_material_id' => $aceiteHidraulico->id,
                'cantidad' => 3, // 3 canecas físicas
                'volumen_unitario' => 20.00, // Cada caneca contiene 20 Litros
                'destination_or_source' => 'Distribuidor Mobil S.A.',
                'responsible_user' => 'Supervisor de Planta',
                'notes' => 'Abastecimiento de lubricantes para stock de mantenimiento técnico',
                'movement_date' => '2026-06-12',
                'is_annuled' => false,
            ]);
        }

        // Consumo por mantenimiento técnico (Salida de 5 litros sueltos)
        if ($aceiteHidraulico) {
            InventoryMovement::create([
                'type' => 'salida_mantenimiento',
                'product_id' => null,
                'raw_material_id' => $aceiteHidraulico->id,
                'cantidad' => 0, // 0 porque no se sacó una caneca física completa de la bodega
                'volumen_unitario' => 5.00, // Mapeamos los 5 litros consumidos en el volumen operativo
                'destination_or_source' => 'Extrusora #01',
                'responsible_user' => 'Mecánico de Turno',
                'notes' => 'Cambio parcial de fluido hidráulico ISO 68 y limpieza de filtros',
                'movement_date' => '2026-06-13',
                'is_annuled' => false,
            ]);
        }
    }
}