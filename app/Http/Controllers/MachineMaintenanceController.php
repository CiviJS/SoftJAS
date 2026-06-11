<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\MaintenanceService;
use App\Models\Machine;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class MachineMaintenanceController extends Controller
{
    protected $maintenanceService;

    public function __construct(MaintenanceService $maintenanceService)
    {
        $this->maintenanceService = $maintenanceService;
    }

    public function index(): View
    {
        $maintenances = $this->maintenanceService->getHistory();
        return view('maintenances.index', compact('maintenances'));
    }

    public function create(): View
    {
        // Solo traer máquinas que no estén borradas lógicamente para el formulario
        $machines = Machine::whereIn('status', ['mantenimiento', 'inactiva'])->orderBy('name')->get();
        return view('maintenances.create', compact('machines'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'machine_id' => 'required|exists:machines,id',
            'maintenance_date' => 'required|date',
            'type' => 'required|in:Preventivo,Correctivo,Calibracion,Otro',
            'description' => 'required|string|min:10',
            'responsible' => 'nullable|string|max:255',
        ]);

        try {
            $this->maintenanceService->createMaintenance($validated);
            return redirect()->route('maintenances.index')
                ->with('success', 'Registro de mantenimiento añadido a la hoja de vida del equipo.');
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }
    }
}