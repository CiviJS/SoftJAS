<?php

namespace App\Services;

use App\Models\MachineMaintenance;
use App\Models\RawMaterial;
use App\Models\Machine;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use App\Events\OilWasChanged;

class MaintenanceService
{
    /** Historial paginado. Filtros: maquina (id), tipo (Preventivo|Correctivo|Calibracion|Otro), q (descripción/responsable) */
    public function getHistory(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = MachineMaintenance::with(['machine', 'rawMaterials', 'creator']);

        if (!empty($filters['maquina'])) {
            $query->where('machine_id', (int) $filters['maquina']);
        }
        if (!empty($filters['tipo'])) {
            $query->where('type', $filters['tipo']);
        }
        if (!empty($filters['q'])) {
            $term = '%' . $filters['q'] . '%';
            $query->where(fn ($q) => $q->where('description', 'like', $term)->orWhere('responsible', 'like', $term));
        }

        return $query->orderBy('maintenance_date', 'desc')
            ->orderBy('created_at', 'desc')
            ->paginate($perPage)
            ->withQueryString();
    }

    /** Conteo por tipo para las pestañas */
    public function getTypeCounts(array $filters = []): array
    {
        $query = MachineMaintenance::query();
        if (!empty($filters['maquina'])) {
            $query->where('machine_id', (int) $filters['maquina']);
        }

        $counts = $query->selectRaw('type, COUNT(*) as total')->groupBy('type')->pluck('total', 'type');

        return ['todos' => (int) $counts->sum()] + $counts->map(fn ($v) => (int) $v)->all();
    }

    public function createMaintenance(array $data): MachineMaintenance
    {
        return DB::transaction(function () use ($data) {
            // flag enviado desde el formulario (radio Sí/No) para saber si hubo cambio de aceite
            $huboCambioAceite = filter_var($data['cambio_de_aceite'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $unidadesGastadas = (int) ($data['unidades_aceite'] ?? 1);

            if ($huboCambioAceite && !empty($data['raw_material_id'])) {
                $oilMaterial = RawMaterial::findOrFail($data['raw_material_id']);

                if ($oilMaterial->unidades < $unidadesGastadas) {
                    throw new Exception('Stock de ' . $oilMaterial->name . ' no es suficiente. Disponible: ' . $oilMaterial->unidades . ' unidades.');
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

            if (in_array($data['type'], ['Preventivo', 'Correctivo', 'Calibracion'], true)) {
                $machine->update([
                    'status' => 'activa',
                    'last_maintenance_at' => $data['maintenance_date'],
                ]);
            }

            if ($huboCambioAceite) {
                // El listener actualiza la máquina y descuenta el lubricante vía kardex
                event(new OilWasChanged($maintenance, $data['raw_material_id'] ?? null, $unidadesGastadas));
            }

            return $maintenance;
        });
    }
}
