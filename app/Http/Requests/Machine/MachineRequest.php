<?php

namespace App\Http\Requests\Machine;

use App\Models\Machine;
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
            'type' => 'nullable|in:' . implode(',', Machine::TYPES),
            'screw_diameter_mm' => 'nullable|numeric|min:0.01|max:9999',
            'screw_ratio' => 'nullable|string|max:255',
            'status' => 'required|in:' . implode(',', Machine::STATUSES),
            'maintenance_frequency_days' => 'required|integer|min:1|max:3650',
            'Oil_Change_frecuency_days' => 'required|integer|min:1|max:3650',
            'last_maintenance_at' => 'nullable|date|before_or_equal:today',
            'last_OilChange_at' => 'nullable|date|before_or_equal:today',
            // El navegador ya la reduce antes de subirla; 8 MB cubre fotos sin comprimir
            'image' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:8192',
            'remove_image' => 'nullable|boolean',
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nombre',
            'brand' => 'marca',
            'model' => 'modelo',
            'type' => 'tipo de maquinaria',
            'screw_diameter_mm' => 'diámetro del husillo',
            'screw_ratio' => 'relación L/D',
            'status' => 'estado',
            'maintenance_frequency_days' => 'frecuencia de mantenimiento',
            'Oil_Change_frecuency_days' => 'frecuencia de cambio de aceite',
            'last_maintenance_at' => 'último mantenimiento',
            'last_OilChange_at' => 'último cambio de aceite',
            'image' => 'foto',
        ];
    }
}
