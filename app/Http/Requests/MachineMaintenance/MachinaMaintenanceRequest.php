<?php

namespace App\Http\Requests\MachineMaintenance;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
            'machine_id' => ['required', Rule::exists('machines', 'id')->whereNull('deleted_at')],
            'maintenance_date' => 'required|date|before_or_equal:today',
            'type' => 'required|in:Preventivo,Correctivo,Calibracion,Otro',
            'cambio_de_aceite' => 'required|boolean',
            'description' => 'required|string|min:10|max:5000',
            'responsible' => 'nullable|string|max:255',
            'unidades_aceite' => 'exclude_unless:cambio_de_aceite,1,true|required|integer|min:1|max:1000',
            'raw_material_id' => ['exclude_unless:cambio_de_aceite,1,true', 'required', Rule::exists('raw_materials', 'id')->whereNull('deleted_at')],
        ];
    }

    public function attributes(): array
    {
        return [
            'machine_id' => 'máquina',
            'maintenance_date' => 'fecha de intervención',
            'type' => 'tipo de tarea',
            'cambio_de_aceite' => 'cambio de aceite',
            'description' => 'descripción',
            'responsible' => 'responsable',
            'unidades_aceite' => 'unidades de aceite',
            'raw_material_id' => 'lubricante',
        ];
    }
}
