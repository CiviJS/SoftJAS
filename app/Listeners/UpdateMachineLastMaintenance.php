<?php

namespace App\Listeners;

use App\Events\OilWasChanged;
use App\Models\RawMaterial;
use App\Services\InventoryMovementService;

/**
 * Reacciona a un cambio de aceite:
 *  1. Actualiza la fecha del último cambio de aceite de la máquina.
 *  2. Vincula el lubricante usado al mantenimiento (tabla maintenance_raw_material).
 *  3. Descuenta el stock registrando una "salida_mantenimiento" en el kardex.
 *
 * Es síncrono y se ejecuta DENTRO de la transacción de MaintenanceService::createMaintenance:
 * si el descuento falla (stock insuficiente) se revierte también el mantenimiento.
 *
 * IMPORTANTE: el stock se descuenta UNA sola vez, a través de InventoryMovementService.
 * No se debe hacer decrement() manual aquí.
 */
class UpdateMachineLastMaintenance
{
    protected $movementService;

    public function __construct(InventoryMovementService $movementService)
    {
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
            'last_OilChange_at' => $maintenance->maintenance_date,
        ]);

        if (!$event->materialId) {
            return;
        }

        $oilMaterial = RawMaterial::find($event->materialId);

        if (!$oilMaterial) {
            return;
        }

        $maintenance->rawMaterials()->attach($oilMaterial->id, [
            'cantidad_usada' => $event->unidades,
        ]);

        $this->movementService->registerMovement([
            'type' => 'salida_mantenimiento',
            'id' => $oilMaterial->id,
            'quantity' => $event->unidades,
            'destination_or_source' => $machine->name,
            'responsible_user' => $maintenance->responsible ?? 'Sistema',
            'notes' => 'Consumo automatizado por cambio de aceite. Mantenimiento ID: ' . $maintenance->id,
            'movement_date' => $maintenance->maintenance_date,
        ]);
    }
}
