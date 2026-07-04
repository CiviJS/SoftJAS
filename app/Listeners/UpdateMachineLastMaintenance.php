<?php

namespace App\Listeners;

use App\Events\OilWasChanged;
use App\Models\RawMaterial;
use App\Services\InventoryMovementService;

class UpdateMachineLastMaintenance
{
    public $afterCommit = true;
    protected $movementService;
    public function __construct(InventoryMovementService $movementService){
        $this->movementService = $movementService;
    }

    public function handle(OilWasChanged $event): void
    {
        $maintenance = $event->maintenance;
        $machine = $maintenance->machine;

        if (!$machine) {
            return;
        }

        $machine->update([
            'last_OilChange_at' => $maintenance->maintenance_date
        ]);

        if ($event->materialId) {
            $oilMaterial = RawMaterial::find($event->materialId);

            if ($oilMaterial) {
                $maintenance->rawMaterials()->attach($oilMaterial->id, [
                    'cantidad_usada' => $event->unidades,
                ]);

                $oilMaterial->decrement('unidades', $event->unidades);
                $oilMaterial->decrement('stock_total', $event->unidades * $oilMaterial->volumen_unitario);

                $this->movementService->registerMovement([
                    'type' => 'salida_mantenimiento',
                    'id' => $oilMaterial->id,
                    'quantity' => $event->unidades,
                    'volumen_unitario' => $oilMaterial->volumen_unitario,
                    'destination_or_source' => $machine->name,
                    'responsible_user' => $maintenance->responsible ?? 'Sistema',
                    'notes' => 'Consumo automatizado por cambio de aceite. Mantenimiento ID: ' . $maintenance->id,
                    'movement_date' => $maintenance->maintenance_date,
                ]);

            }
        }
    }
}