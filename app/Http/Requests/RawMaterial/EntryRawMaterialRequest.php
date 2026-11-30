<?php

namespace App\Http\Requests\RawMaterial;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EntryRawMaterialRequest extends FormRequest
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
            'raw_material_id' => ['required', 'integer', Rule::exists('raw_materials', 'id')->whereNull('deleted_at')],
            'quantity' => 'required|integer|min:1|max:1000000',
            'destination_or_source' => 'required|string|max:255',
            'movement_date' => 'required|date|before_or_equal:today',
            'notes' => 'nullable|string|max:1000',
        ];
    }

    public function attributes(): array
    {
        return [
            'raw_material_id' => 'materia prima',
            'quantity' => 'cantidad',
            'destination_or_source' => 'origen / proveedor',
            'movement_date' => 'fecha de recepción',
            'notes' => 'notas',
        ];
    }
}
