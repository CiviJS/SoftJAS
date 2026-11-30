<?php

namespace App\Http\Controllers;

use App\Http\Requests\User\PasswordRequest;
use App\Http\Requests\User\UserRequest;
use App\Models\User;
use App\Services\UserService;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(protected UserService $userService)
    {
    }

    // ─── Administración (ver: view-users · crear/editar: manage-users) ───

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:100',
            'rol' => ['nullable', Rule::in(array_keys(User::ROLES))],
            'estado' => 'nullable|in:inactivos',
        ]);

        $users = $this->userService->getPaginated($filters);
        $counts = $this->userService->getRoleCounts();

        return view('users.index', compact('users', 'counts', 'filters'));
    }

    public function create(): View
    {
        return view('users.create');
    }

    public function store(UserRequest $request): RedirectResponse
    {
        try {
            $user = $this->userService->createUser($request->validated());
        } catch (Exception $e) {
            return back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }

        return redirect()->route('users.index')
            ->with('success', "Cuenta creada para {$user->name} ({$user->role_label}). Entrégale su correo y la contraseña temporal.");
    }

    public function edit(User $user): View
    {
        return view('users.edit', compact('user'));
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        try {
            // El formulario del superusuario no envía "is_active": se conserva activo
            $active = $request->has('is_active') ? $request->boolean('is_active') : true;
            $this->userService->updateUser($user, ['is_active' => $active] + $request->validated());
        } catch (Exception $e) {
            return back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }

        return redirect()->route('users.index')->with('success', "Se actualizó la cuenta de {$user->name}.");
    }

    // ─── Roles (solo lectura) ───

    public function roles(): View
    {
        $counts = $this->userService->getRoleCounts();

        return view('users.roles', compact('counts'));
    }

    // ─── Mi cuenta (cualquier usuario) ───

    public function profile(Request $request): View
    {
        return view('users.profile', ['user' => $request->user()]);
    }

    public function updatePassword(PasswordRequest $request): RedirectResponse
    {
        try {
            $this->userService->changeOwnPassword($request->user(), $request->input('current_password'), $request->input('password'));
        } catch (Exception $e) {
            return back()->withErrors(['current_password' => $e->getMessage()]);
        }

        return redirect()->route('profile')->with('success', 'Tu contraseña se cambió correctamente.');
    }
}
