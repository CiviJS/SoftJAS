<?php

namespace App\Observers;

use App\Models\MachineMaintenance;

class MachineMaintenanceObserver
{
    // created(): removido por la implementacion de un patron mejor (evento OilWasChanged +
    // MaintenanceService). Su funcion era actualizar el ultimo soporte de la maquina.

    /**
     * Si se elimina un mantenimiento, la máquina vuelve a tomar como "último cambio de aceite"
     * el mantenimiento restante más reciente que consumió lubricante (tiene materiales vinculados).
     *
     * El stock del lubricante NO se devuelve aquí: el consumo quedó registrado en el kardex como
     * "salida_mantenimiento" y se revierte anulando ese movimiento desde Movimientos.
     */
    public function deleted(MachineMaintenance $maintenance): void
    {
        $machine = $maintenance->machine;

        if (!$machine) {
            return;
        }

        $lastOilChange = $machine->maintenances()
            ->whereHas('rawMaterials')
            ->orderBy('maintenance_date', 'desc')
            ->first();

        $machine->update([
            'last_OilChange_at' => $lastOilChange?->maintenance_date,
        ]);
    }
}
