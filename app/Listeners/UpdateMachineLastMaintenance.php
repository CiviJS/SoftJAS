<?php
namespace App\Listeners;

use App\Events\OilWasChanged;

class UpdateMachineLastMaintenance
{
    public function handle(OilWasChanged $event): void
    {
        $maintenance = $event->maintenance;
        $machine = $maintenance->machine;
        $fechaMantenimiento = \Carbon\Carbon::parse($maintenance->maintenance_date);
        $fechaUltimoSoporte = $machine->last_maintenance_at ? \Carbon\Carbon::parse($machine->last_maintenance_at) : null;

        if (!$fechaUltimoSoporte || $fechaMantenimiento->greaterThan($fechaUltimoSoporte)) {
            $machine->update([
                'last_maintenance_at' => $maintenance->maintenance_date
            ]);
        }
    

    }
}