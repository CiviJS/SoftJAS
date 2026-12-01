<?php

namespace App\Http\Requests\RawMaterial;

use App\Http\Requests\Concerns\HandlesWeightQuantity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Ingreso de materia prima, por bultos o por peso total (ej. "5 toneladas").
 */
class EntryRawMaterialRequest extends FormRequest
{
    use HandlesWeightQuantity;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->prepareWeightMode();
    }

    public function rules(): array
    {
        return [
            'raw_material_id' => ['required', 'integer', Rule::exists('raw_materials', 'id')->whereNull('deleted_at')],
            ...$this->weightRules(),
            'destination_or_source' => 'required|string|max:255',
            'movement_date' => 'required|date|before_or_equal:today',
            'notes' => 'nullable|string|max:1000',
        ];
    }

    public function after(): array
    {
        return [fn (Validator $v) => $this->tonnesOnlyForKilograms($v, $this->input('raw_material_id'))];
    }

    public function messages(): array
    {
        return $this->weightMessages('que llegó');
    }

    public function attributes(): array
    {
        return [
            'raw_material_id' => 'materia prima',
            ...$this->weightAttributes(),
            'destination_or_source' => 'origen / proveedor',
            'movement_date' => 'fecha de recepción',
            'notes' => 'notas',
        ];
    }
}
