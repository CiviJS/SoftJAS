<?php

namespace App\Http\Controllers;

use App\Services\TypeMaterialService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Exception;

class TypeMaterialController extends Controller
{
    protected $typeMaterialService;

  
    public function __construct(TypeMaterialService $typeMaterialService)
    {
        $this->typeMaterialService = $typeMaterialService;
    }


    public function index(): View
    {
        $types = $this->typeMaterialService->getAllTypes();

        // Opcional: Si quieres mostrar los eliminados en una papelera dentro de la misma vista
        $trashedTypes = $this->typeMaterialService->getTrashedTypes();

        return view('type_materials.index', compact('types', 'trashedTypes'));
    }

   
    public function create(): View
    {
        return view('type_materials.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:type_materials,name',
            'description' => 'nullable|string|max:255',
        ], [
            'name.unique' => 'Esta clasificación ya se encuentra registrada en el sistema.',
        ]);

        $this->typeMaterialService->createType($validated);

        return redirect()->route('type-materials.index')
            ->with('success', 'La clasificación de material se registró correctamente.');
    }

 
    public function edit(int $id): View
    {
        // Reutilizamos el panel todo en uno, cargando el registro a modificar
        $typeMaterial = $this->typeMaterialService->findById($id);

        // Volvemos a traer las listas para que no queden vacías en el renderizado
        $types = $this->typeMaterialService->getAllTypes();
        $trashedTypes = $this->typeMaterialService->getTrashedTypes();

        return view('type_materials.index', compact('typeMaterial', 'types', 'trashedTypes'));
    }

  
    public function update(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:type_materials,name,' . $id,
            'description' => 'nullable|string|max:255',
        ], [
            'name.unique' => 'Ese nombre de clasificación ya está siendo usado por otro registro.',
        ]);

        $this->typeMaterialService->updateType($id, $validated);

        return redirect()->route('type-materials.index')
            ->with('success', 'La clasificación se actualizó correctamente.');
    }

    
    public function destroy(int $id): RedirectResponse
    {
        try {
            $this->typeMaterialService->deleteType($id);

            return redirect()->route('type-materials.index')
                ->with('success', 'La clasificación fue movida a la papelera correctamente.');

        } catch (Exception $e) {
            // Captura la excepción de nuestra regla de negocio (si tiene materiales asociados)
            return redirect()->route('type-materials.index')
                ->with('error', $e->getMessage());
        }
    }

  
    public function restore(int $id): RedirectResponse
    {
        $this->typeMaterialService->restoreType($id);

        return redirect()->route('type-materials.index')
            ->with('success', 'La clasificación ha sido restaurada e incorporada al catálogo activo.');
    }

  
    public function forceDelete(int $id): RedirectResponse
    {
        $this->typeMaterialService->forceDeleteType($id);

        return redirect()->route('type-materials.index')
            ->with('success', 'La clasificación ha sido eliminada permanentemente de la base de datos.');
    }
}