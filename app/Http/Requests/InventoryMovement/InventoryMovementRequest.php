<?php

namespace App\Http\Requests\InventoryMovement;

use App\Http\Requests\Concerns\HandlesWeightQuantity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Consumo de materia prima (por bultos o por peso), producción y despacho (por bultos).
 */
class InventoryMovementRequest extends FormRequest
{
    use HandlesWeightQuantity;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // El producto terminado siempre se cuenta en bultos
        $this->prepareWeightMode($this->input('type') === 'salida_mp');
    }

    public function rules(): array
    {
        // El "id" apunta a una tabla distinta según el tipo de movimiento
        $table = $this->input('type') === 'salida_mp' ? 'raw_materials' : 'products';

        return [
            // entrada_mp tiene su propio flujo (RawMaterialController::storeEntry)
            'type' => 'required|in:salida_mp,entrada_pt,salida_pt',
            'id' => ['required', 'integer', Rule::exists($table, 'id')->whereNull('deleted_at')],
            ...$this->weightRules(),
            'destination_or_source' => 'required|string|max:255',
            'movement_date' => 'required|date|before_or_equal:today',
            'notes' => 'nullable|string|max:1000',
        ];
    }

    public function after(): array
    {
        return [fn (Validator $v) => $this->tonnesOnlyForKilograms($v, $this->input('id'))];
    }

    public function messages(): array
    {
        return $this->weightMessages('que sale');
    }

    public function attributes(): array
    {
        return [
            'type' => 'tipo de operación',
            'id' => $this->input('type') === 'salida_mp' ? 'materia prima' : 'producto',
            ...$this->weightAttributes(),
            'quantity' => 'cantidad',
            'destination_or_source' => 'origen / destino',
            'movement_date' => 'fecha',
            'notes' => 'notas',
        ];
    }

    /** Datos listos para InventoryMovementService::registerMovement */
    public function movementData(): array
    {
        return collect($this->validated())
            ->only(['type', 'id', 'destination_or_source', 'movement_date', 'notes'])
            ->merge($this->movementQuantities())
            ->all();
    }
}
