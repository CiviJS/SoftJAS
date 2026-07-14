<?php

namespace App\Http\Requests\MachineMaintenance;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class MachinaMaintenanceRequest extends FormRequest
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
            'machine_id' => 'required|exists:machines,id',
            'maintenance_date' => 'required|date',
            'type' => 'required|in:Preventivo,Correctivo,Calibracion,Otro',
            'cambio_de_aceite' => 'required|boolean',
            'description' => 'required|string|min:10',
            'responsible' => 'nullable|string|max:255',
            'unidades_aceite' => 'required_if:cambio_de_aceite,true|nullable|integer|min:1',
            'raw_material_id' => 'required_if:cambio_de_aceite,true|nullable|exists:raw_materials,id',
        ];
    }
}
