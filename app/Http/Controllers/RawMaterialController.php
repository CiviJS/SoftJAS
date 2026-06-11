<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\RawMaterialService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RawMaterialController extends Controller
{
    // Propiedad para almacenar la instancia del servicio
    protected $rawMaterialService;

    /**
     * Inyección de dependencia en el constructor de Laravel.
     */
    public function __construct(RawMaterialService $rawMaterialService)
    {
        $this->rawMaterialService = $rawMaterialService;
    }

    /**
     * Ver Stock: Listado general de materias primas.
     */
    public function index(): View
    {
        $materials = $this->rawMaterialService->getAllMaterials();
        
        return view('raw_materials.index', compact('materials'));
    }


    public function create()
    {
        return view('raw_materials.create'); 
    }


    public function createEntry(): View
    {
        $materials = $this->rawMaterialService->getAllMaterials();
        
        return view('raw_materials.create_entry', compact('materials'));
    }

    /**
     * Procesar el formulario de ingreso e incrementar inventario.
     */

    public function storeEntry(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'raw_material_id' => 'required|exists:raw_materials,id',
            'quantity_bultos' => 'required|integer|min:1',
            'quantity_kg' => 'required|numeric|min:0.01',
            'destination_or_source' => 'required|string|max:255',
            'movement_date' => 'required|date',
            'notes' => 'nullable|string',
        ]);

        $this->rawMaterialService->registerEntry($validated);

        return redirect()->route('raw-materials.index')
            ->with('success', 'El ingreso de materia prima se procesó e incrementó el stock correctamente.');
    }

    public function store(Request $request)
    {
        // Validamos que los datos sean correctos
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'brand' => 'nullable|string|max:255',
            'min_alert_bultos' => 'required|integer|min:0',
        ]);

        $this->rawMaterialService->createMaterial($validated);
        // Redireccionamos al index con un mensaje de éxito
        return redirect()->route('raw-materials.index')
            ->with('success', '¡Nueva materia prima registrada en el catálogo correctamente!');
    }

    /**
     * Mostrar formulario de edición de datos básicos.
     */
    public function edit(int $id): View
    {
        $material = $this->rawMaterialService->findMaterial($id);
        
        return view('raw_materials.edit', compact('material'));
    }

    /**
     * Procesar la actualización (Edición).
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'brand' => 'nullable|string|max:255',
            'min_alert_bultos' => 'required|integer|min:0',
        ]);

        $this->rawMaterialService->updateMaterial($id, $validated);

        return redirect()->route('raw-materials.index')
            ->with('success', 'La materia prima se actualizó correctamente.');
    }
    public function destroy(string $id)
    {
        //ojo esto no mas es SOFTDELETE en el modelo, no borra físicamente el registro de la base de datos, tener en cuenta al momento de escalar la app
        $material = RawMaterial::findOrFail($id);
        
        $material->delete(); 

        return redirect()->route('raw-materials.index')
            ->with('success', 'El material ha sido desactivado del catálogo correctamente.');
    }
}