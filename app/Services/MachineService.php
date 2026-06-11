<?php

namespace App\Services;

use App\Models\Machine;
use Illuminate\Database\Eloquent\Collection;

class MachineService
{
    /**
     * Obtener todas las máquinas ordenadas por nombre.
     */
    public function getAllMachines(): Collection
    {
        return Machine::orderBy('name')->get();
    }

    /**
     * Registrar una nueva máquina usando tus campos técnicos.
     */
    public function createMachine(array $data): Machine
    {
        return Machine::create([
            'name' => $data['name'],
            'model' => $data['model'] ?? null,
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
        $machine = Machine::findOrFail($id);
        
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
        $machine = Machine::findOrFail($id);
        
        $machine->update([
            'name' => $data['name'],
            'model' => $data['model'] ?? null,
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
        $machine = Machine::findOrFail($id);
        $machine->delete(); 
    }
    

    //esto es para eliminar Sin SoftDelete, elimina fisicamente de la bd, puedes escalarlo o usarlo bajo tu riesgo
    public function forceDeleteMachine(int $id): void
    {
        $machine = Machine::findOrFail($id);
        $machine->forceDelete(); // Borrado físico real en PostgreSQL
    }
}