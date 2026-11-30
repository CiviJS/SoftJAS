<?php

namespace App\Http\Controllers;

use App\Services\TypeMaterialService;
use App\Models\TypeMaterial;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Exception;
use App\Http\Requests\TypeMaterial\TypeMaterialRequest;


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
        $trashedTypes = $this->typeMaterialService->getTrashedTypes();

        return view('type_materials.index', compact('types', 'trashedTypes'));
    }

    // El formulario de creación vive en el índice (panel izquierdo)
    public function create(): RedirectResponse
    {
        return redirect()->route('type-materials.index');
    }

    public function store(TypeMaterialRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $this->typeMaterialService->createType($validated);

        return redirect()->route('type-materials.index')
            ->with('success', 'La clasificación de material se registró correctamente.');
    }


    public function edit(TypeMaterial $typeMaterial): View
    {
        $types = $this->typeMaterialService->getAllTypes();
        $trashedTypes = $this->typeMaterialService->getTrashedTypes();

        return view('type_materials.index', compact('typeMaterial', 'types', 'trashedTypes'));
    }


    public function update(TypeMaterialRequest $request, TypeMaterial $typeMaterial): RedirectResponse
    {
        $validated = $request->validated();

        $this->typeMaterialService->updateType($typeMaterial, $validated);

        return redirect()->route('type-materials.index')
            ->with('success', 'La clasificación se actualizó correctamente.');
    }


    public function destroy(TypeMaterial $typeMaterial): RedirectResponse
    {
        try {
            $this->typeMaterialService->deleteType($typeMaterial);

            return redirect()->route('type-materials.index')
                ->with('success', 'La clasificación fue movida a la papelera correctamente.');

        } catch (Exception $e) {
            return redirect()->route('type-materials.index')
                ->with('error', $e->getMessage());
        }
    }


    public function restore(TypeMaterial $typeMaterial): RedirectResponse
    {
        $this->typeMaterialService->restoreType($typeMaterial);

        return redirect()->route('type-materials.index')
            ->with('success', 'La clasificación ha sido restaurada e incorporada al catálogo activo.');
    }


    public function forceDelete(TypeMaterial $typeMaterial): RedirectResponse
    {
        try {
            $this->typeMaterialService->forceDeleteType($typeMaterial);

            return redirect()->route('type-materials.index')
                ->with('success', 'La clasificación ha sido eliminada permanentemente de la base de datos.');
        } catch (Exception $e) {
            return redirect()->route('type-materials.index')
                ->with('error', $e->getMessage());
        }
    }
}
