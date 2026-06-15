<?php

namespace App\Listeners;

use App\Events\OilWasChanged;
use App\Models\RawMaterial;
use Illuminate\Support\Facades\Log;

class UpdateMachineLastMaintenance
{
    public $afterCommit = true;

    public function handle(OilWasChanged $event): void
    {
        $maintenance = $event->maintenance;
        $machine = $maintenance->machine;

        if (!$machine)
            return;

        // 1. Actualiza el semáforo de la máquina
        $machine->update([
            'last_OilChange_at' => $maintenance->maintenance_date
        ]);

        // 2. Descontar del inventario de RawMaterial de forma exacta
        if ($event->materialId) {
            $oilMaterial = RawMaterial::find($event->materialId);

            if ($oilMaterial) {
                // MATEMÁTICA REAL: Calculamos los Kilos usando el volumen unitario de tu modelo
                // Ej: 2 canecas * 20.00 kg = 40.00 kg totales gastados
                $kilosGastados = $event->unidades * $oilMaterial->volumen_unitario;

                // Guardamos en la tabla pivote usando las columnas de tu relación
                $maintenance->rawMaterials()->attach($oilMaterial->id, [
                    'quantity_bultos' => $event->unidades, // En este caso, unidades/canecas de aceite
                    'quantity_kg' => $kilosGastados,       // Los kilos reales equivalentes
                ]);

                // Restamos del stock físico de tu tabla
                $oilMaterial->decrement('unidades', $event->unidades);
                $oilMaterial->decrement('stock_total', $kilosGastados);
            }
        }
    }
}