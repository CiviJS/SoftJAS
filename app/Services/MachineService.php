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

    public function getAllMachinesWithMaintenainces(): Collection
    {
        return $this->model->with('mantenainces')->orderBy('name')->get();
    }

    public function getMachineByIdWithMaintenances(int $id): Machine
    {
        return $this->model->with('maintenances')->findOrFail($id); // Corregido aquí también
    }


    public function createMachine(array $data): Machine
    {
        return $this->model->create([
            'name' => $data['name'],
            'model' => $data['model'] ?? null,
            'brand' => 'required|string|max:255', 
            'screw_diameter_mm' => $data['screw_diameter_mm'] ?? null,
            'screw_ratio' => $data['screw_ratio'] ?? null,
            'status' => $data['status'] ?? 'activa',
        ]);
    }

    /**
     * Actualizar el estado operativo usando tu ENUM exacto.
     */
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
    /**
     * Actualizar los datos técnicos de una máquina existente.
     */
    public function updateMachine(int $id, array $data): Machine
    {
        $machine = $this->model->findOrFail($id);

        $machine->update([
            'name' => $data['name'],
            'model' => $data['model'] ?? null,
            'brand' => 'required|string|max:255', 
            'screw_diameter_mm' => $data['screw_diameter_mm'] ?? null,
            'screw_ratio' => $data['screw_ratio'] ?? null,
            'status' => $data['status'],
        ]);

        return $machine;
    }

    /**
     * Eliminar una máquina de la base de datos.
     */
    public function deleteMachine(int $id): void
    {
        $machine = $this->model->findOrFail($id);
        $machine->delete();
    }


    //esto es para eliminar Sin SoftDelete, elimina fisicamente de la bd, puedes escalarlo o usarlo bajo tu riesgo
    public function forceDeleteMachine(int $id): void
    {
        $machine = $this->model->findOrFail($id);
        $machine->forceDelete();
    }

    public function findMachine(int $id): Machine
    {
        $Machine = $this->model->findOrFail($id);
        return $Machine;
    }
}