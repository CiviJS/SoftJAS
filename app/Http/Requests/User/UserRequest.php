<?php

namespace App\Http\Requests\User;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Crear / editar usuarios (solo superusuario, ver ruta con can:manage-users).
 * Al editar, la contraseña es opcional: vacía = no se cambia.
 */
class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-users') ?? false;
    }

    public function rules(): array
    {
        $editing = $this->route('user');

        return [
            'name' => 'required|string|max:120',
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($editing)],
            // El superusuario no se asigna desde aquí: es único
            'role' => ['required', Rule::in([User::ADMIN, User::OPERADOR, ...($editing?->isSuperAdmin() ? [User::SUPERADMIN] : [])])],
            'is_active' => 'nullable|boolean',
            'password' => [$editing ? 'nullable' : 'required', 'confirmed', Password::min(8)->letters()->numbers()],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nombre',
            'email' => 'correo',
            'role' => 'rol',
            'password' => 'contraseña',
        ];
    }
}
