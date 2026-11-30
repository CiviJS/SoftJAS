<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\MaintenanceService;
use App\Services\MachineService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use App\Services\RawMaterialService;
use App\Http\Requests\MachineMaintenance\MachinaMaintenanceRequest;

class MachineMaintenanceController extends Controller
{
    // Clasificación de materia prima de la que se listan los lubricantes (coincidencia por slug)
    private const OIL_TYPE = 'lubricantes';

    protected $rawmaterials;
    protected $maintenanceService;
    protected $machineService;

    public function __construct(MaintenanceService $maintenanceService, MachineService $machineService, RawMaterialService $rawmaterials)
    {
        $this->machineService = $machineService;
        $this->rawmaterials = $rawmaterials;
        $this->maintenanceService = $maintenanceService;
    }

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:100',
            'maquina' => 'nullable|integer',
            'tipo' => 'nullable|in:Preventivo,Correctivo,Calibracion,Otro',
        ]);

        $maintenances = $this->maintenanceService->getHistory($filters);
        $counts = $this->maintenanceService->getTypeCounts($filters);
        $machines = $this->machineService->getAllMachines();

        return view('maintenances.index', compact('maintenances', 'counts', 'machines', 'filters'));
    }

    public function create(): View
    {
        $machines = $this->machineService->getAllMachines();
        $oils = $this->rawmaterials->getMaterialsByType(self::OIL_TYPE);
        return view('maintenances.create', compact('machines', 'oils'));
    }

    public function store(MachinaMaintenanceRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        if (empty($validated['responsible'])) {
            $validated['responsible'] = $request->user()->name;
        }

        try {
            $this->maintenanceService->createMaintenance($validated);
            return redirect()->route('maintenances.index')
                ->with('success', 'Registro de mantenimiento añadido a la hoja de vida del equipo.');
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }
    }
}
