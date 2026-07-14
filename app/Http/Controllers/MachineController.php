<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\InventoryMovement;
use App\Models\Machine;
use App\Services\MachineService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use App\Http\Requests\Machine\MachineRequest;

class MachineController extends Controller
{
    protected $machineService;

    public function __construct(MachineService $machineService)
    {
        $this->machineService = $machineService;
    }

    public function index(): View
    {
        $machines = $this->machineService->getAllMachines();
        return view('machines.index', compact('machines'));
    }

    public function create(): View
    {
        return view('machines.create');
    }

    public function store(MachineRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        try {
            $this->machineService->createMachine($validated);
            return redirect()->route('machines.index')
                ->with('success', 'Máquina registrada correctamente en el sistema de planta.');
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function update(MachineRequest $request, Machine $machine): RedirectResponse
    {
        $validated = $request->validated();

        try {
            $this->machineService->updateMachine($machine, $validated);
            return redirect()->route('machines.index')
                ->with('success', 'Especificaciones de la máquina actualizadas correctamente.');
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function changeStatus(Request $request, Machine $machine): RedirectResponse
    {
        $request->validate(['status' => 'required|in:activa,mantenimiento,inactiva']);

        try {
            $this->machineService->updateStatus($machine, $request->status);
            return redirect()->route('machines.index')
                ->with('success', 'Estado de la máquina actualizado.');
        } catch (\Exception $e) {
            return redirect()->route('machines.index')->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function edit(Machine $machine): View
    {

        $maintenances = $machine->maintenances()
            ->orderBy('maintenance_date', 'desc')
            ->paginate(5);

        return view('machines.edit', compact('machine', 'maintenances'));
    }

    public function destroy(Machine $machine): RedirectResponse
    {
        try {
            $this->machineService->deleteMachine($machine);
            return redirect()->route('machines.index')
                ->with('success', 'La máquina fue eliminada permanentemente del sistema.');
        } catch (\Exception $e) {
            return redirect()->route('machines.index')
                ->with('errors', 'No se pudo eliminar la máquina: ' . $e->getMessage());
        }
    }
}