<?php

namespace App\Http\Requests\RawMaterial;

use App\Models\InventoryMovement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Desecho de materia prima: siempre con motivo y con el detalle de qué pasó.
 */
class DisposalRawMaterialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'raw_material_id' => ['required', 'integer', Rule::exists('raw_materials', 'id')->whereNull('deleted_at')],
            'quantity' => 'required|integer|min:1|max:1000000',
            'reason' => ['required', Rule::in(array_keys(InventoryMovement::DISPOSAL_REASONS))],
            'notes' => 'required|string|min:5|max:1000',
            'movement_date' => 'required|date|before_or_equal:today',
        ];
    }

    public function attributes(): array
    {
        return [
            'raw_material_id' => 'materia prima',
            'quantity' => 'cantidad',
            'reason' => 'motivo',
            'notes' => 'detalle de lo ocurrido',
            'movement_date' => 'fecha',
        ];
    }
}
