<?php

namespace App\Http\Requests\RawMaterial;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RawMaterialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'type_material_id' => ['required', Rule::exists('type_materials', 'id')->whereNull('deleted_at')],
            'name' => 'required|string|max:255',
            'brand' => 'nullable|string|max:255',
            'volumen_unitario' => 'required|numeric|min:0.01|max:9999999',
            'unit_type' => 'required|string|in:ml,l,kg',
            'min_alert_unidades' => 'required|integer|min:0|max:1000000',
        ];

        // Solo al crear: carga que llega junto con el material nuevo (opcional)
        if ($this->isMethod('post')) {
            $rules += [
                'initial_net' => 'nullable|numeric|min:0.01|max:99999999',
                'initial_unit' => ['nullable', Rule::in(['base', 't']), Rule::prohibitedIf(fn () => $this->input('initial_unit') === 't' && $this->input('unit_type') !== 'kg')],
                'initial_bags' => 'nullable|integer|min:1|max:1000000',
                'initial_source' => 'nullable|required_with:initial_net|string|max:255',
            ];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'initial_unit.prohibited' => 'Las toneladas solo aplican a materiales que se miden en kilogramos.',
            'initial_source.required_with' => 'Indica de qué proveedor llega la carga.',
        ];
    }

    public function attributes(): array
    {
        return [
            'type_material_id' => 'clasificación',
            'name' => 'nombre',
            'brand' => 'marca',
            'volumen_unitario' => 'contenido por envase',
            'unit_type' => 'tipo de unidad',
            'min_alert_unidades' => 'alerta de stock mínimo',
            'initial_net' => 'cantidad que llega',
            'initial_unit' => 'unidad',
            'initial_bags' => 'bultos que llegan',
            'initial_source' => 'proveedor',
        ];
    }

    /** Datos de la ficha técnica, sin los campos de la carga inicial */
    public function materialData(): array
    {
        return collect($this->validated())->except(['initial_net', 'initial_unit', 'initial_bags', 'initial_source'])->all();
    }

    /** Carga inicial en la unidad del material, o null si no se declaró */
    public function initialStock(): ?array
    {
        $net = $this->validated('initial_net');
        if ($net === null || $net === '') {
            return null;
        }

        return [
            'net_quantity' => $this->validated('initial_unit') === 't' ? (float) $net * 1000 : (float) $net,
            'quantity' => (int) ($this->validated('initial_bags') ?? 0),
            'destination_or_source' => $this->validated('initial_source'),
        ];
    }
}
