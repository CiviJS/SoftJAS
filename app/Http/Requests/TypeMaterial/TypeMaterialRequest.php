<?php

namespace App\Http\Requests\TypeMaterial;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TypeMaterialRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Al actualizar se ignora el propio registro: guardar sin cambiar el nombre no debe fallar
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('type_materials', 'name')->ignore($this->route('type_material') ?? $this->route('typeMaterial')),
            ],
            'description' => 'nullable|string|max:255',
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nombre del tipo',
            'description' => 'descripción',
        ];
    }
}
