<?php

namespace App\Http\Requests\RawMaterial;

use App\Models\RawMaterial;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Ingreso de materia prima. Dos formas de declarar la carga:
 *  - bultos: cuántos bultos/canecas/envases llegaron (el neto se calcula con el contenido por envase).
 *  - peso:   el peso o volumen total exacto (ej. 5 toneladas); los bultos son opcionales.
 */
class EntryRawMaterialRequest extends FormRequest
{
    public const MODES = ['bultos', 'peso'];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['mode' => $this->input('mode', 'bultos')]);
    }

    public function rules(): array
    {
        return [
            'raw_material_id' => ['required', 'integer', Rule::exists('raw_materials', 'id')->whereNull('deleted_at')],
            'mode' => ['required', Rule::in(self::MODES)],
            'quantity' => ['nullable', 'required_if:mode,bultos', 'integer', 'min:1', 'max:1000000'],
            'net_quantity' => ['nullable', 'required_if:mode,peso', 'numeric', 'min:0.01', 'max:99999999'],
            'net_unit' => ['nullable', Rule::in(['base', 't'])],
            'destination_or_source' => 'required|string|max:255',
            'movement_date' => 'required|date|before_or_equal:today',
            'notes' => 'nullable|string|max:1000',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($this->input('mode') !== 'peso' || $this->input('net_unit') !== 't') {
                    return;
                }
                $material = RawMaterial::find($this->input('raw_material_id'));
                if ($material && $material->unit_type !== 'kg') {
                    $validator->errors()->add('net_unit', 'Las toneladas solo aplican a materiales que se miden en kilogramos.');
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'quantity.required_if' => 'Indica cuántos bultos llegaron.',
            'net_quantity.required_if' => 'Indica el peso o volumen total que llegó.',
        ];
    }

    public function attributes(): array
    {
        return [
            'raw_material_id' => 'materia prima',
            'mode' => 'forma de registro',
            'quantity' => 'cantidad de bultos',
            'net_quantity' => 'cantidad total',
            'net_unit' => 'unidad',
            'destination_or_source' => 'origen / proveedor',
            'movement_date' => 'fecha de recepción',
            'notes' => 'notas',
        ];
    }

    /** Datos para InventoryMovementService::registerMovement según la forma elegida */
    public function movementQuantities(): array
    {
        if ($this->validated('mode') === 'peso') {
            $net = (float) $this->validated('net_quantity');

            return [
                'quantity' => (int) ($this->validated('quantity') ?? 0),
                'net_quantity' => $this->validated('net_unit') === 't' ? $net * 1000 : $net,
            ];
        }

        return ['quantity' => (int) $this->validated('quantity')];
    }
}
