<?php

namespace App\Http\Requests\InventoryMovement;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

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
        return [

            'type' => 'required|in:salida_mp,entrada_pt,salida_pt',
            'id' => 'required|integer',
            'quantity' => 'required|integer|min:1', //cantidad usada
            'destination_or_source' => 'required|string|max:255',
            'movement_date' => 'required|date',
            'notes' => 'nullable|string',
        ];

    }
}
