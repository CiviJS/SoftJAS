<?php

namespace App\Services;

use App\Models\MachineMaintenance;
use App\Models\RawMaterial;
use App\Models\Machine;
use Exception;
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
        return DB::transaction(function () use ($data) {
            //esto es un flag que use en el front para saber si hubo cambio de aceite para saber que procesar xd
            $huboCambioAceite = filter_var($data['cambio_de_aceite'] ?? false, FILTER_VALIDATE_BOOLEAN);

            if ($huboCambioAceite && !empty($data['raw_material_id'])) {
                $oilMaterial = RawMaterial::findOrFail($data['raw_material_id']);
                $unidadesGastadas = $data['unidades_aceite'] ?? 1;

                if ($oilMaterial->unidades < $unidadesGastadas) {
                    throw new Exception('Stock de ' . $oilMaterial->name . ' no es suficiente. Disponible: cfff ' . $oilMaterial->unidades);
                }
            }

            $maintenance = MachineMaintenance::create([
                'machine_id' => $data['machine_id'],
                'maintenance_date' => $data['maintenance_date'],
                'type' => $data['type'],
                'description' => $data['description'],
                'responsible' => $data['responsible'] ?? 'Técnico de Planta',
            ]);

            $machine = Machine::findOrFail($data['machine_id']);
            
            if (in_array($data['type'], ['Preventivo', 'Correctivo', 'Calibracion'])) {
                $machine->update([
                    'status' => 'activa',
                    'last_maintenance_at' => $data['maintenance_date']
                ]);
            }

            if ($huboCambioAceite) {
                $materialId = $data['raw_material_id'] ?? null;
                $unidadesGastadas = $data['unidades_aceite'] ?? 1; 
                event(new OilWasChanged($maintenance, $materialId, $unidadesGastadas));
            }

            return $maintenance;
        });
    }
}