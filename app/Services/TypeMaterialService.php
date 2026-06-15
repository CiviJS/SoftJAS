<?php

namespace App\Services;

use App\Models\TypeMaterial;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Exception;

class TypeMaterialService
{
 
    public function getAllTypes(): Collection
    {
        return TypeMaterial::orderBy('name', 'asc')->get();
    }

 
    public function getTrashedTypes(): Collection
    {
        return TypeMaterial::onlyTrashed()->orderBy('deleted_at', 'desc')->get();
    }

    public function findById(int $id): TypeMaterial
    {
        return TypeMaterial::findOrFail($id);
    }

    public function createType(array $data): TypeMaterial
    {
        if (!isset($data['slug']) && isset($data['name'])) {
            $data['slug'] = Str::slug($data['name']);
        }

        return TypeMaterial::create($data);
    }

    
    public function updateType(int $id, array $data): TypeMaterial
    {
        $typeMaterial = $this->findById($id);

        if (isset($data['name']) && (!isset($data['slug']) || empty($data['slug']))) {
            $data['slug'] = Str::slug($data['name']);
        }

        $typeMaterial->update($data);

        return $typeMaterial;
    }

    
    public function deleteType(int $id): bool
    {
        $typeMaterial = $this->findById($id);

        // REGLA DE NEGOCIO CRÍTICA:
        // Si el tipo ya tiene materias primas asociadas en el catálogo (ej: Madera tiene estibas),
        // no podemos permitir el borrado porque rompería la visual del inventario actual.
        if ($typeMaterial->rawMaterials()->exists()) {
            throw new Exception("No se puede eliminar esta clasificación porque actualmente contiene materias primas o insumos registrados en el catálogo.");
        }

        return $typeMaterial->delete();
    }

    //Por si quieres meter restore
    public function restoreType(int $id): bool
    {
        // Buscamos el registro exclusivamente en la papelera (trashed)
        $typeMaterial = TypeMaterial::onlyTrashed()->findOrFail($id);
        
        return $typeMaterial->restore();
    }


    public function forceDeleteType(int $id): bool
    {
        $typeMaterial = TypeMaterial::onlyTrashed()->findOrFail($id);
        
        return $typeMaterial->forceDelete();
    }
}