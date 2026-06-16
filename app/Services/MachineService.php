<?php

namespace App\Services;

use App\Models\Machine;
use Illuminate\Database\Eloquent\Collection;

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

    public function createMachine(array $data): Machine
    {
        
        return $this->model->create([
            'name'                       => $data['name'],
            'brand'                      => $data['brand'], 
            'model'                      => $data['model'] ?? null,
            'screw_diameter_mm'          => $data['screw_diameter_mm'] ?? null,
            'screw_ratio'                => $data['screw_ratio'] ?? null,
            'status'                     => $data['status'] ?? 'activa',
            
      
            'maintenance_frequency_days' => $data['maintenance_frequency_days'],
            'Oil_Change_frecuency_days'  => $data['Oil_Change_frecuency_days'],
            'last_maintenance_at'        => $data['last_maintenance_at'] ?? null,
            'last_OilChange_at'          => $data['last_OilChange_at'] ?? null,
        ]);
    }
    public function updateStatus(int $id, string $newStatus): Machine
    {
        $machine = $this->model->findOrFail($id);

        $validStatuses = ['activa', 'mantenimiento', 'inactiva'];
        if (!in_array($newStatus, $validStatuses)) {
            throw new \Exception("Estado operativo no válido.");
        }

        $machine->update(['status' => $newStatus]);
        return $machine;
    }

    public function updateMachine(int $id, array $data): Machine
    {
        $machine = $this->model->findOrFail($id);

        $machine->update([
            'name'                       => $data['name'],
            'brand'                      => $data['brand'], 
            'model'                      => $data['model'] ?? null,
            'screw_diameter_mm'          => $data['screw_diameter_mm'] ?? null,
            'screw_ratio'                => $data['screw_ratio'] ?? null,
            'status'                     => $data['status'],
            'maintenance_frequency_days' => $data['maintenance_frequency_days'],
            'Oil_Change_frecuency_days'  => $data['Oil_Change_frecuency_days'],
            'last_maintenance_at'        => $data['last_maintenance_at'] ?? $machine->last_maintenance_at,
            'last_OilChange_at'          => $data['last_OilChange_at'] ?? $machine->last_OilChange_at,
        ]);

        return $machine;
    }

  
    public function deleteMachine(int $id): void
    {
        $machine = $this->model->findOrFail($id);
        $machine->delete();
    }

    
    public function forceDeleteMachine(int $id): void
    {
        $machine = $this->model->findOrFail($id);
        $machine->forceDelete();
    }

    public function findMachine(int $id): Machine
    {
        return $this->model->findOrFail($id);
    }
}