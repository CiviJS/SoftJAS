<?php

namespace App\Http\Requests\RawMaterial;

use App\Http\Requests\Concerns\HandlesWeightQuantity;
use App\Models\InventoryMovement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Desecho de materia prima: siempre con motivo y con el detalle de qué pasó.
 * Se puede declarar por bultos o por peso (ej. "se regaron 12 kg").
 */
class DisposalRawMaterialRequest extends FormRequest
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
            'reason' => ['required', Rule::in(array_keys(InventoryMovement::DISPOSAL_REASONS))],
            'notes' => 'required|string|min:5|max:1000',
            'movement_date' => 'required|date|before_or_equal:today',
        ];
    }

    public function after(): array
    {
        return [fn (Validator $v) => $this->tonnesOnlyForKilograms($v, $this->input('raw_material_id'))];
    }

    public function messages(): array
    {
        return $this->weightMessages('que se desecha');
    }

    public function attributes(): array
    {
        return [
            'raw_material_id' => 'materia prima',
            ...$this->weightAttributes(),
            'reason' => 'motivo',
            'notes' => 'detalle de lo ocurrido',
            'movement_date' => 'fecha',
        ];
    }
}
