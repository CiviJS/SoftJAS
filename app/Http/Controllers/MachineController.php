<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\MachineService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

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

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'model' => 'nullable|string|max:255',
            'screw_diameter_mm' => 'nullable|numeric|min:0.01',
            'screw_ratio' => 'nullable|string|max:255',
            'status' => 'required|in:activa,mantenimiento,inactiva',
        ]);

        try {
            $this->machineService->createMachine($validated);
            return redirect()->route('machines.index')
                ->with('success', 'Máquina registrada en el sistema de planta.');
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function changeStatus(Request $request, int $id): RedirectResponse
    {
        $request->validate(['status' => 'required|in:activa,mantenimiento,inactiva']);

        try {
            $this->machineService->updateStatus($id, $request->status);
            return redirect()->route('machines.index')
                ->with('success', 'Estado de la máquina actualizado.');
        } catch (\Exception $e) {
            return redirect()->route('machines.index')->withErrors(['error' => $e->getMessage()]);
        }
    }
    /**
     * Actualizar los datos técnicos de una máquina existente.
     */
   /**
     * Mostrar el formulario de edición con los datos actuales.
     */
    public function edit(int $id): \Illuminate\View\View
    {
        $machine = \App\Models\Machine::findOrFail($id);
        return view('machines.edit', compact('machine'));
    }

    /**
     * Procesar la actualización de la máquina.
     */
    public function update(Request $request, int $id): \Illuminate\Http\RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'model' => 'nullable|string|max:255',
            'screw_diameter_mm' => 'nullable|numeric|min:0.01',
            'screw_ratio' => 'nullable|string|max:255',
            'status' => 'required|in:activa,mantenimiento,inactiva',
        ]);

        try {
            $this->machineService->updateMachine($id, $validated);
            return redirect()->route('machines.index')
                ->with('success', 'Especificaciones de la máquina actualizadas correctamente.');
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Eliminar la máquina del sistema.
     */
    public function destroy(int $id): \Illuminate\Http\RedirectResponse
    {
        try {
            $this->machineService->deleteMachine($id);
            return redirect()->route('machines.index')
                ->with('success', 'La máquina fue eliminada permanentemente del sistema.');
        } catch (\Exception $e) {
            return redirect()->route('machines.index')
                ->withErrors(['error' => 'No se pudo eliminar la máquina: ' . $e->getMessage()]);
        }
    }
}