<?php

namespace App\Http\Requests\InventoryMovement;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InventoryMovementRequest extends FormRequest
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
        // El "id" apunta a una tabla distinta según el tipo de movimiento
        $table = $this->input('type') === 'salida_mp' ? 'raw_materials' : 'products';

        return [
            // entrada_mp tiene su propio flujo (RawMaterialController::storeEntry)
            'type' => 'required|in:salida_mp,entrada_pt,salida_pt',
            'id' => ['required', 'integer', Rule::exists($table, 'id')->whereNull('deleted_at')],
            'quantity' => 'required|integer|min:1|max:1000000',
            'destination_or_source' => 'required|string|max:255',
            'movement_date' => 'required|date|before_or_equal:today',
            'notes' => 'nullable|string|max:1000',
        ];
    }

    public function attributes(): array
    {
        return [
            'type' => 'tipo de operación',
            'id' => $this->input('type') === 'salida_mp' ? 'materia prima' : 'producto',
            'quantity' => 'cantidad',
            'destination_or_source' => 'origen / destino',
            'movement_date' => 'fecha',
            'notes' => 'notas',
        ];
    }
}
