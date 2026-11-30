<?php

namespace App\Http\Requests\RawMaterial;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
            'type_material_id' => ['required', Rule::exists('type_materials', 'id')->whereNull('deleted_at')],
            'name' => 'required|string|max:255',
            'brand' => 'nullable|string|max:255',
            'volumen_unitario' => 'required|numeric|min:0.01|max:9999999',
            'unit_type' => 'required|string|in:ml,l,kg',
            'min_alert_unidades' => 'required|integer|min:0|max:1000000',
        ];
    }

    public function attributes(): array
    {
        return [
            'type_material_id' => 'clasificación',
            'name' => 'nombre',
            'brand' => 'marca',
            'volumen_unitario' => 'contenido por envase',
            'unit_type' => 'tipo de unidad',
            'min_alert_unidades' => 'alerta de stock mínimo',
        ];
    }
}
