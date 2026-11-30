<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Machine;
use App\Services\MachineService;
use App\Services\MachineImageService;
use App\Models\MachineImage;
use Illuminate\Http\Response;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use App\Http\Requests\Machine\MachineRequest;

class MachineController extends Controller
{
    protected $machineService;
    protected $imageService;

    public function __construct(MachineService $machineService, MachineImageService $imageService)
    {
        $this->machineService = $machineService;
        $this->imageService = $imageService;
    }

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:100',
            'estado' => ['nullable', Rule::in(Machine::STATUSES)],
            'alerta' => 'nullable|in:vencidas',
        ]);

        $machines = $this->machineService->getPaginated($filters);
        $counts = $this->machineService->getStatusCounts();

        return view('machines.index', compact('machines', 'counts', 'filters'));
    }

    /**
     * Sirve la foto optimizada. La URL lleva ?v=<hash>, así que el navegador la guarda
     * un año sin volver a pedirla; si la foto cambia, cambia la URL.
     */
    public function image(Request $request, Machine $machine): Response
    {
        $image = MachineImage::where('machine_id', $machine->id)->firstOrFail();
        $etag = '"' . $image->hash . '"';

        $headers = [
            'Content-Type' => $image->mime,
            'Cache-Control' => 'private, max-age=31536000, immutable',
            'ETag' => $etag,
            'X-Content-Type-Options' => 'nosniff',
        ];

        if ($request->header('If-None-Match') === $etag) {
            return response('', 304, $headers);
        }

        return response(base64_decode($image->data), 200, $headers + ['Content-Length' => $image->bytes]);
    }

    public function create(): View
    {
        return view('machines.create');
    }

    public function store(MachineRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        try {
            $machine = $this->machineService->createMachine($validated);
            if ($request->hasFile('image')) {
                $this->imageService->store($machine, $request->file('image'));
            }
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
            $this->machineService->updateMachine($machine, collect($validated)->except(['image', 'remove_image'])->all());
            if ($request->hasFile('image')) {
                $this->imageService->store($machine, $request->file('image'));
            } elseif ($request->boolean('remove_image')) {
                $this->imageService->delete($machine);
            }
            return redirect()->route('machines.index')
                ->with('success', 'Especificaciones de la máquina actualizadas correctamente.');
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function changeStatus(Request $request, Machine $machine): RedirectResponse
    {
        $request->validate(['status' => ['required', Rule::in(Machine::STATUSES)]]);

        try {
            $this->machineService->updateStatus($machine, $request->status);
            return redirect()->route('machines.index')
                ->with('success', "Estado de {$machine->name} actualizado.");
        } catch (\Exception $e) {
            return redirect()->route('machines.index')->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function edit(Machine $machine): View
    {
        $machine->load('image');
        $maintenances = $this->machineService->getMaintenanceLog($machine);

        return view('machines.edit', compact('machine', 'maintenances'));
    }

    public function destroy(Machine $machine): RedirectResponse
    {
        try {
            $this->machineService->deleteMachine($machine);
            return redirect()->route('machines.index')
                ->with('success', 'La máquina fue retirada del sistema. Su hoja de vida se conserva para auditoría.');
        } catch (\Exception $e) {
            // 'error' (no 'errors'): 'errors' está reservado para el ViewErrorBag de validación
            return redirect()->route('machines.index')
                ->with('error', 'No se pudo eliminar la máquina: ' . $e->getMessage());
        }
    }
}
