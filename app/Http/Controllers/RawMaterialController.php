<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\RawMaterialService;
use App\Services\TypeMaterialService;
use App\Models\RawMaterial; 
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use App\Services\InventoryMovementService;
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
        // Nota técnica: Asegúrate de que en tu RawMaterialService se use ->with('typeMaterial')
        // para prevenir consultas N+1 al renderizar el nombre de la clasificación.
        $materials = $this->rawMaterialService->getAllMaterials();

        return view('raw_materials.index', compact('materials'));
    }


    public function create(): View
    {
        // Traemos las clasificaciones dinámicas para llenar el <select> de la vista
        $typeMaterials = $this->typeMaterialService->getAllTypes();

        return view('raw_materials.create', compact('typeMaterials'));
    }


    public function createEntry(): View
    {
        $materials = $this->rawMaterialService->getAllMaterials();

        return view('raw_materials.create_entry', compact('materials'));
    }


    public function storeEntry(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'raw_material_id' => 'required|exists:raw_materials,id',
            'quantity' => 'required|integer|min:1',
            'destination_or_source' => 'required|string|max:255',
            'movement_date' => 'required|date',
            'notes' => 'nullable|string',
        ]);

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


    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'type_material_id' => 'required|exists:type_materials,id',
            'name' => 'required|string|max:255',
            'brand' => 'nullable|string|max:255',
            'volumen_unitario' => 'required|numeric|min:0.01',
            'unit_type' => 'required|string|in:ml,l,kg',
            'min_alert_unidades' => 'required|integer|min:0',
        ]);

        $this->rawMaterialService->createMaterial($validated);

        return redirect()->route('raw-materials.index')
            ->with('success', '¡Nuevo material registrado en el catálogo correctamente!');
    }

 
    public function edit(int $id): View
    {
        $material = $this->rawMaterialService->findMaterial($id);
        
        // También pasamos las clasificaciones por si se requiere cambiar de tipo
        $typeMaterials = $this->typeMaterialService->getAllTypes();

        return view('raw_materials.edit', compact('material', 'typeMaterials'));
    }

   
    public function update(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'type_material_id' => 'required|exists:type_materials,id',
            'name' => 'required|string|max:255',
            'brand' => 'nullable|string|max:255',
            'volumen_unitario' => 'required|numeric|min:0.01',
            'unit_type' => 'required|string|in:ml,l,kg',
            'min_alert_unidades' => 'required|integer|min:0',
        ]);

        $this->rawMaterialService->updateMaterial($id, $validated);

        return redirect()->route('raw-materials.index')
            ->with('success', 'La materia prima se actualizó correctamente.');
    }

 
    public function destroy(string $id): RedirectResponse
    {
        // Mantenemos el SoftDelete usando Eloquent directo como lo tenías estructurado
        $material = RawMaterial::findOrFail($id);
        $material->delete();

        return redirect()->route('raw-materials.index')
            ->with('success', 'El material ha sido desactivado del catálogo correctamente.');
    }
}