<?php

namespace App\Http\Requests\Product;


use Illuminate\Foundation\Http\FormRequest;

class ProductRequest extends FormRequest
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
            'specification' => 'required|string|max:255',
            'notes' => 'nullable|string|max:1000',
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nombre comercial',
            'specification' => 'especificación técnica',
            'notes' => 'notas',
        ];
    }
}
