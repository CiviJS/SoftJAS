<?php

namespace App\Http\Requests\Machine;


use Illuminate\Foundation\Http\FormRequest;

class MachineRequest extends FormRequest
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
            'name' => 'required|string|max:255',
            'brand' => 'required|string|max:255',
            'model' => 'nullable|string|max:255',
            'screw_diameter_mm' => 'nullable|numeric|min:0.01',
            'screw_ratio' => 'nullable|string|max:255',
            'status' => 'required|in:activa,mantenimiento,inactiva',
            'maintenance_frequency_days' => 'required|integer|min:1',
            'Oil_Change_frecuency_days' => 'required|integer|min:1',
            'last_maintenance_at' => 'nullable|date',
            'last_OilChange_at' => 'nullable|date',
        ];
    }
}
