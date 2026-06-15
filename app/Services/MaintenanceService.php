<?php

namespace App\Services;

use App\Models\MachineMaintenance;
use App\Models\Machine;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use App\Events\OilWasChanged;
class MaintenanceService
{
    public function getHistory(): Collection
    {
        return MachineMaintenance::with('machine')
            ->orderBy('maintenance_date', 'desc')
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function createMaintenance(array $data): MachineMaintenance
    {
        // Usamos una transacción de base de datos para asegurar que si algo falla, no se guarde nada.
        return DB::transaction(function () use ($data) {

            // 1. Se crea el registro del mantenimiento en su propia tabla
            $maintenance = MachineMaintenance::create([
                'machine_id' => $data['machine_id'],
                'maintenance_date' => $data['maintenance_date'],
                'type' => $data['type'],
                'description' => $data['description'],
                'responsible' => $data['responsible'] ?? null,
            ]);

            // 2. Nos comunicamos con el modelo de Máquinas
            $machine = Machine::findOrFail($data['machine_id']);

            // 3. Regla de negocio automatizada:
            // Si el mantenimiento fue preventivo, correctivo o o,
            // asumimos que el técnico ya intervino el equipo y este queda listo ("activa").
            if (in_array($data['type'], ['Preventivo', 'Correctivo', 'Calibracion'])) {
                $machine->update([
                    'status' => 'activa'
                ]);
            }
            // 3. mejor usar event listener que el patron observer xd... 

            if ($data['cambio_de_aceite'] ?? false) {
                event(new OilWasChanged($maintenance));
            }

            return $maintenance;
        });
    }
}