<?php

namespace App\Observers;

use App\Models\MachineMaintenance;
use App\Models\RawMaterial;
class MachineMaintenanceObserver
{

    // public function created(MachineMaintenance $maintenance): void
    // {
    //    
    //     $machine = $maintenance->machine;

    //     $fechaMantenimiento = \Carbon\Carbon::parse($maintenance->maintenance_date);
    //     $fechaUltimoSoporte = $machine->last_maintenance_at ? \Carbon\Carbon::parse($machine->last_maintenance_at) : null;

    //     if (!$fechaUltimoSoporte || $fechaMantenimiento->greaterThan($fechaUltimoSoporte)) {
    //         $machine->update([
    //             'last_maintenance_at' => $maintenance->maintenance_date
    //         ]);
    //     }
    // }
    // removido por la implementacion de un patron mejor; Su funcion: cada que hace un mantenimiento a una maquina, se actualiza el ultimo soporte 


    // por si se elimina un mantenimiento , se actualize al ultimo mantenimiento anterior mas reciente que si sea valido

    public function deleted(MachineMaintenance $maintenance): void
    {
        $machine = $maintenance->machine;
        $ultimoMantenimientoRestante = $machine->maintenances()
            ->where('cambio_de_aceite', true)
            ->orderBy('maintenance_date', 'desc')
            ->first();

        $machine->update([
            'last_maintenance_at' => $ultimoMantenimientoRestante ? $ultimoMantenimientoRestante->maintenance_date : null
        ]);
        if ($maintenance->materia_prima_id && $maintenance->cantidad_usada > 0) {
            $insumo = RawMaterial::findOrFail($maintenance->materia_prima_id);
            $insumo->increment('stock', $maintenance->cantidad_usada);
        }
    
        }
}