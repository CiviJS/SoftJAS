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
        return DB::transaction(function () use ($data) {

            // 1. Crear el registro histórico del mantenimiento técnico
            $maintenance = MachineMaintenance::create([
                'machine_id' => $data['machine_id'],
                'maintenance_date' => $data['maintenance_date'],
                'type' => $data['type'],
                'description' => $data['description'],
                'responsible' => $data['responsible'] ?? 'Técnico de Planta',
            ]);

            // 2. Traer la máquina para aplicar reglas operativas inmediatas
            $machine = Machine::findOrFail($data['machine_id']);

            // 3. Regla de negocio de disponibilidad:
            // Cualquier intervención técnica exitosa levanta el equipo a estado operativo
            if (in_array($data['type'], ['Preventivo', 'Correctivo', 'Calibracion'])) {
                $machine->update([
                    'status' => 'activa',
                    // ¡OJO AQUÍ! Sincronizamos la fecha base del semáforo general de inmediato
                    'last_maintenance_at' => $data['maintenance_date']
                ]);

                // (Opcional) Si quieres llevar el desacoplamiento al extremo, podrías disparar:
                // event(new MachineWasMaintained($maintenance));
            }

            // 4. Tu brillante decisión: Arquitectura basada en eventos para sub-procesos específicos
            $huboCambioAceite = filter_var($data['cambio_de_aceite'] ?? false, FILTER_VALIDATE_BOOLEAN);

            if ($huboCambioAceite) {
                // Capturas lo que seleccionó el usuario en el formulario
                $materialId = $data['raw_material_id'] ?? null;
                $unidadesGastadas = $data['unidades_aceite'] ?? 1; 

                event(new OilWasChanged($maintenance, $materialId, $unidadesGastadas));
            }

            return $maintenance;
        });
    }
}