<?php

namespace App\Services;

use App\Models\TypeMaterial;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Exception;

class TypeMaterialService
{
    public function getAllTypes(): Collection
    {
        return DB::transaction(
            fn() =>
            TypeMaterial::orderBy('name', 'asc')->get()
        );
    }

    public function getTrashedTypes(): Collection
    {
        return DB::transaction(
            fn() =>
            TypeMaterial::onlyTrashed()->orderBy('deleted_at', 'desc')->get()
        );
    }

    public function findById(int $id): TypeMaterial
    {
        return DB::transaction(
            fn() =>
            TypeMaterial::findOrFail($id)
        );
    }

    public function createType(array $data): TypeMaterial
    {
        return DB::transaction(function () use ($data) {
            if (!isset($data['slug']) && isset($data['name'])) {
                $data['slug'] = Str::slug($data['name']);
            }

            return TypeMaterial::create($data);
        });
    }

    public function updateType(TypeMaterial $typeMaterial, array $data): TypeMaterial
    {
        return DB::transaction(function () use ($typeMaterial, $data) {

            if (isset($data['name']) && (!isset($data['slug']) || empty($data['slug']))) {
                $data['slug'] = Str::slug($data['name']);
            }

            $typeMaterial->update($data);

            return $typeMaterial;
        });
    }

    public function deleteType(TypeMaterial $typeMaterial): bool
    {
        return DB::transaction(function () use ($typeMaterial) {
            // REGLA DE NEGOCIO CRITICA:
            // Si el tipo ya tiene materias primas asociadas en el catálogo,
            // no podemos permitir el borrado.
            if ($typeMaterial->rawMaterials()->exists()) {
                throw new Exception("No se puede eliminar esta clasificación porque actualmente contiene materias primas o insumos registrados en el catálogo.");
            }

            return $typeMaterial->delete();
        });
    }

    // Por si quieres meter restore
    public function restoreType(TypeMaterial $typeMaterial): bool
    {
        return DB::transaction(function () use ($typeMaterial) {

            return $typeMaterial->restore();
        });
    }

    public function forceDeleteType(TypeMaterial $typeMaterial): bool
    {
        return DB::transaction(function () use ($typeMaterial) {

            return $typeMaterial->forceDelete();
        });
    }
}