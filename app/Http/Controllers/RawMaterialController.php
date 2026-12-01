<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\RawMaterialService;
use App\Services\TypeMaterialService;
use App\Models\RawMaterial;

use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use App\Services\InventoryMovementService;
use App\Http\Requests\RawMaterial\RawMaterialRequest;
use App\Http\Requests\RawMaterial\EntryRawMaterialRequest;
use App\Http\Requests\RawMaterial\DisposalRawMaterialRequest;
use App\Models\InventoryMovement;
use Illuminate\Http\Request;
use Exception;
use Illuminate\Support\Facades\DB;


class RawMaterialController extends Controller
{
    protected $rawMaterialService;
    protected $typeMaterialService;
    protected $movementService;

    public function __construct(
        RawMaterialService $rawMaterialService,
        InventoryMovementService $movementService,
        TypeMaterialService $typeMaterialService
    ) {
        $this->rawMaterialService = $rawMaterialService;
        $this->movementService = $movementService;
        $this->typeMaterialService = $typeMaterialService;
    }


    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:100',
            'tipo' => 'nullable|integer',
            'estado' => 'nullable|in:criticos,estables',
        ]);

        $materials = $this->rawMaterialService->getPaginated($filters);
        $summary = $this->rawMaterialService->getSummary($filters);
        $typeMaterials = $this->typeMaterialService->getAllTypes();

        return view('raw_materials.index', compact('materials', 'summary', 'typeMaterials', 'filters'));
    }


    public function create(): View
    {
        $typeMaterials = $this->typeMaterialService->getAllTypes();

        return view('raw_materials.create', compact('typeMaterials'));
    }


    public function createEntry(): View
    {
        $materials = $this->rawMaterialService->getAllMaterials();

        return view('raw_materials.create_entry', compact('materials'));
    }


    public function storeEntry(EntryRawMaterialRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        try {
            $this->movementService->registerMovement([
                'type' => 'entrada_mp',
                'id' => $validated['raw_material_id'],
                ...$request->movementQuantities(),
                'destination_or_source' => $validated['destination_or_source'],
                'responsible_user' => $request->user()->name,
                'movement_date' => $validated['movement_date'],
                'notes' => $validated['notes'] ?? null,
            ]);
        } catch (Exception $e) {
            return redirect()->back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }

        return redirect()->route('raw-materials.index')
            ->with('success', 'El ingreso de materia prima se procesó e incrementó el stock correctamente.');
    }


    public function createDisposal(): View
    {
        $materials = $this->rawMaterialService->getAllMaterials()->where('unidades', '>', 0)->values();
        $reasons = InventoryMovement::DISPOSAL_REASONS;

        return view('raw_materials.create_disposal', compact('materials', 'reasons'));
    }

    // Desecho: sale del inventario con motivo obligatorio y queda en el kardex
    public function storeDisposal(DisposalRawMaterialRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        try {
            $this->movementService->registerMovement([
                'type' => 'desecho_mp',
                'id' => $validated['raw_material_id'],
                'quantity' => $validated['quantity'],
                'reason' => $validated['reason'],
                'destination_or_source' => 'Desecho: ' . InventoryMovement::DISPOSAL_REASONS[$validated['reason']],
                'responsible_user' => $request->user()->name,
                'movement_date' => $validated['movement_date'],
                'notes' => $validated['notes'],
            ]);
        } catch (Exception $e) {
            return redirect()->back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }

        return redirect()->route('raw-materials.index')
            ->with('success', 'El desecho quedó registrado en el kardex y el stock se descontó.');
    }

    public function store(RawMaterialRequest $request): RedirectResponse
    {
        $initial = $request->initialStock();

        try {
            // Ficha y carga inicial juntas: si el ingreso falla, el material tampoco se crea
            DB::transaction(function () use ($request, $initial) {
                $material = $this->rawMaterialService->createMaterial($request->materialData());

                if ($initial) {
                    $this->movementService->registerMovement($initial + [
                        'type' => 'entrada_mp',
                        'id' => $material->id,
                        'responsible_user' => $request->user()->name,
                        'movement_date' => now()->toDateString(),
                        'notes' => 'Carga inicial al crear el material.',
                    ]);
                }
            });
        } catch (Exception $e) {
            return redirect()->back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }

        return redirect()->route('raw-materials.index')
            ->with('success', $initial
                ? 'Material registrado y su carga inicial quedó en el kardex.'
                : '¡Nuevo material registrado en el catálogo correctamente!');
    }


    public function edit(RawMaterial $material): View
    {
        $typeMaterials = $this->typeMaterialService->getAllTypes();

        return view('raw_materials.edit', compact('material', 'typeMaterials'));
    }

    // El nombre del parámetro ($material) debe coincidir con {material} de la ruta
    // para que el Route Model Binding inyecte el registro real.
    public function update(RawMaterialRequest $request, RawMaterial $material): RedirectResponse
    {
        $validated = $request->validated();

        $this->rawMaterialService->updateMaterial($material, $validated);

        return redirect()->route('raw-materials.index')
            ->with('success', 'La materia prima se actualizó correctamente.');
    }


    public function destroy(RawMaterial $material): RedirectResponse
    {
        $this->rawMaterialService->deleteMaterial($material);

        return redirect()->route('raw-materials.index')
            ->with('success', 'El material ha sido desactivado del catálogo correctamente.');
    }
}
