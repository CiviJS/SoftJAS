<?php

namespace App\Http\Requests\Concerns;

use App\Models\RawMaterial;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Cantidad de materia prima por bultos o por peso total.
 *
 *  - mode=bultos: `quantity` bultos/canecas/envases (el neto es cantidad × contenido por envase).
 *  - mode=peso:   `net_quantity` exacto en la unidad del material, o en toneladas (`net_unit=t`, solo kg).
 *                 `quantity` es opcional: si no se informa, el servicio estima los bultos.
 *
 * Lo usan el ingreso, el consumo y el desecho de materia prima.
 */
trait HandlesWeightQuantity
{
    public const QUANTITY_MODES = ['bultos', 'peso'];

    protected function prepareWeightMode(bool $allowed = true): void
    {
        $this->merge(['mode' => $allowed ? $this->input('mode', 'bultos') : 'bultos']);
    }

    protected function weightRules(): array
    {
        return [
            'mode' => ['required', Rule::in(self::QUANTITY_MODES)],
            'quantity' => ['nullable', 'required_if:mode,bultos', 'integer', 'min:1', 'max:1000000'],
            'net_quantity' => ['nullable', 'required_if:mode,peso', 'numeric', 'min:0.01', 'max:99999999'],
            'net_unit' => ['nullable', Rule::in(['base', 't'])],
        ];
    }

    /** "Indica el peso o volumen total que llegó / que sale / que se desecha." */
    protected function weightMessages(string $what): array
    {
        return [
            'quantity.required_if' => 'Indica la cantidad de bultos.',
            'net_quantity.required_if' => "Indica el peso o volumen total {$what}.",
        ];
    }

    protected function weightAttributes(): array
    {
        return [
            'mode' => 'forma de registro',
            'quantity' => 'cantidad de bultos',
            'net_quantity' => 'cantidad total',
            'net_unit' => 'unidad',
        ];
    }

    /** Las toneladas solo tienen sentido para materiales que se miden en kg */
    protected function tonnesOnlyForKilograms(Validator $validator, mixed $materialId): void
    {
        if ($this->input('mode') !== 'peso' || $this->input('net_unit') !== 't') {
            return;
        }

        $material = RawMaterial::find($materialId);
        if ($material && $material->unit_type !== 'kg') {
            $validator->errors()->add('net_unit', 'Las toneladas solo aplican a materiales que se miden en kilogramos.');
        }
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
