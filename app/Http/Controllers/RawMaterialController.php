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


    public function index(): View
    {
     
        $materials = $this->rawMaterialService->getAllMaterials();

        return view('raw_materials.index', compact('materials'));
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

        $this->movementService->registerMovement([
            'type' => 'entrada_mp',
            'id' => $validated['raw_material_id'],
            'quantity' => $validated['quantity'],
            'destination_or_source' => $validated['destination_or_source'],
            'movement_date' => $validated['movement_date'],
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()->route('raw-materials.index')
            ->with('success', 'El ingreso de materia prima se procesó e incrementó el stock correctamente.');
    }


    public function store(RawMaterialRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $this->rawMaterialService->createMaterial($validated);

        return redirect()->route('raw-materials.index')
            ->with('success', '¡Nuevo material registrado en el catálogo correctamente!');
    }

 
    public function edit(RawMaterial $material): View
    {
            
        $typeMaterials = $this->typeMaterialService->getAllTypes();

        return view('raw_materials.edit', compact('material', 'typeMaterials'));
    }

   
    public function update(RawMaterialRequest $request, RawMaterial $rawMaterial): RedirectResponse
    {
        $validated = $request->validated();

        $this->rawMaterialService->updateMaterial($rawMaterial, $validated);

        return redirect()->route('raw-materials.index')
            ->with('success', 'La materia prima se actualizó correctamente.');
    }

 
    public function destroy(RawMaterial $material): RedirectResponse
    {

        $material->delete();
        return redirect()->route('raw-materials.index')
            ->with('success', 'El material ha sido desactivado del catálogo correctamente.');
    }
}