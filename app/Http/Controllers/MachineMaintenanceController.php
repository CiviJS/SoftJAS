<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\MaintenanceService;
use App\Services\MachineService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use App\Services\RawMaterialService;

class MachineMaintenanceController extends Controller
{
    protected $rawmaterials;
    protected $maintenanceService;
    protected $machineService;

    public function __construct(MaintenanceService $maintenanceService, MachineService $machineService, RawMaterialService $rawmaterials)
    {
        $this->machineService = $machineService;
        $this->rawmaterials = $rawmaterials;
        $this->maintenanceService = $maintenanceService;
    }

    public function index(): View
    {
        $maintenances = $this->maintenanceService->getHistory();
        return view('maintenances.index', compact('maintenances'));
    }

    public function create(): View
    {
        $machines = $this->machineService->getAllMachines();
        $oils = $this->rawmaterials->getMaterialsByType('Lubricantes y Químicos');
        return view('maintenances.create', compact('machines', 'oils'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'machine_id' => 'required|exists:machines,id',
            'maintenance_date' => 'required|date',
            'type' => 'required|in:Preventivo,Correctivo,Calibracion,Otro',
            'cambio_de_aceite' => 'required|boolean',
            'description' => 'required|string|min:10',
            'responsible' => 'nullable|string|max:255',
            'unidades_aceite' => 'required_if:cambio_de_aceite,true|nullable|integer|min:1',
            'raw_material_id' => 'required_if:cambio_de_aceite,true|nullable|exists:raw_materials,id',
        ]);

        if ($validated['cambio_de_aceite']) {
            $validated['unidades'] = $validated['unidades_aceite'];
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