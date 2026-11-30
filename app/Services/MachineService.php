<?php

namespace App\Services;

use App\Models\Machine;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Exception;

class MachineService
{
    protected $model;

    public function __construct(Machine $model)
    {
        $this->model = $model;
    }

    public function getAllMachines(): Collection
    {
        return $this->model->orderBy('name')->get();
    }

    /**
     * Listado paginado con foto (solo metadatos). Filtros: q (nombre/marca/modelo),
     * estado (activa|mantenimiento|inactiva), alerta = vencidas.
     */
    public function getPaginated(array $filters = [], int $perPage = 12): LengthAwarePaginator
    {
        $query = $this->model->newQuery()->with('image');

        if (!empty($filters['q'])) {
            $term = '%' . $filters['q'] . '%';
            $query->where(fn ($q) => $q->where('name', 'like', $term)
                ->orWhere('brand', 'like', $term)
                ->orWhere('model', 'like', $term));
        }
        if (!empty($filters['estado']) && in_array($filters['estado'], Machine::STATUSES, true)) {
            $query->where('status', $filters['estado']);
        }

        // "Vencidas" depende de un cálculo en PHP (accesor): se filtra por ids
        if (($filters['alerta'] ?? null) === 'vencidas') {
            $ids = $this->model->newQuery()->get()
                ->filter(fn ($m) => $m->maintenance_status === 'vencido' || $m->oil_status === 'vencido')
                ->pluck('id');
            $query->whereIn('id', $ids);
        }

        return $query->orderBy('name')->paginate($perPage)->withQueryString();
    }

    /** Conteos para las pestañas de estado */
    public function getStatusCounts(): array
    {
        $byStatus = $this->model->newQuery()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $vencidas = $this->model->newQuery()->get()
            ->filter(fn ($m) => $m->maintenance_status === 'vencido' || $m->oil_status === 'vencido')
            ->count();

        return [
            'todas' => (int) $byStatus->sum(),
            'activa' => (int) ($byStatus['activa'] ?? 0),
            'mantenimiento' => (int) ($byStatus['mantenimiento'] ?? 0),
            'inactiva' => (int) ($byStatus['inactiva'] ?? 0),
            'vencidas' => $vencidas,
        ];
    }

    public function getMachineById(int $id): Machine
    {
        return $this->model->findOrFail($id);
    }

    public function getAllMachinesWithMaintenances(): Collection
    {
        return $this->model->with('maintenances')->orderBy('name')->get();
    }

    public function getMachineByIdWithMaintenances(int $id): Machine
    {
        return $this->model->with('maintenances')->findOrFail($id);
    }

    // Hoja de vida paginada de una máquina (vista de edición)
    public function getMaintenanceLog(Machine $machine, int $perPage = 5): LengthAwarePaginator
    {
        return $machine->maintenances()
            ->with(['rawMaterials', 'creator'])
            ->orderBy('maintenance_date', 'desc')
            ->paginate($perPage);
    }

    public function createMachine(array $data): Machine
    {
        return $this->model->create([
            'name' => $data['name'],
            'brand' => $data['brand'],
            'model' => $data['model'] ?? null,
            'type' => $data['type'] ?? 'extrusora',
            'screw_diameter_mm' => $data['screw_diameter_mm'] ?? null,
            'screw_ratio' => $data['screw_ratio'] ?? null,
            'status' => $data['status'] ?? 'activa',
            'maintenance_frequency_days' => $data['maintenance_frequency_days'],
            'Oil_Change_frecuency_days' => $data['Oil_Change_frecuency_days'],
            'last_maintenance_at' => $data['last_maintenance_at'] ?? null,
            'last_OilChange_at' => $data['last_OilChange_at'] ?? null,
        ]);
    }

    public function updateStatus(Machine $machine, string $newStatus): Machine
    {
        if (!in_array($newStatus, Machine::STATUSES, true)) {
            throw new Exception("Estado operativo no válido.");
        }

        $machine->update(['status' => $newStatus]);
        return $machine;
    }

    public function updateMachine(Machine $machine, array $data): bool
    {
        return DB::transaction(function () use ($machine, $data) {
            return $machine->update($data);
        });
    }

    // Soft delete: la hoja de vida y los movimientos históricos conservan la referencia
    public function deleteMachine(Machine $machine): void
    {
        $machine->delete();
    }

    public function forceDeleteMachine(Machine $machine): void
    {
        $machine->forceDelete();
    }
}
