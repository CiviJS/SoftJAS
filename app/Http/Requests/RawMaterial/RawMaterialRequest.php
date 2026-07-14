<?php

namespace App\Http\Requests\RawMaterial;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class RawMaterialRequest extends FormRequest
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
             'type_material_id' => 'required|exists:type_materials,id',
            'name' => 'required|string|max:255',
            'brand' => 'nullable|string|max:255',
            'volumen_unitario' => 'required|numeric|min:0.01',
            'unit_type' => 'required|string|in:ml,l,kg',
            'min_alert_unidades' => 'required|integer|min:0',

        ];
    }
}
