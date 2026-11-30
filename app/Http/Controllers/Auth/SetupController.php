<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\SetupRequest;
use App\Services\UserService;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Primer acceso al software: si no existe ningún usuario, se crea el superusuario.
 * Una vez creado, esta pantalla deja de existir (404) para siempre.
 */
class SetupController extends Controller
{
    public function __construct(protected UserService $userService)
    {
    }

    public function show(): View
    {
        abort_unless($this->userService->needsSetup(), 404);

        return view('auth.setup');
    }

    public function store(SetupRequest $request): RedirectResponse
    {
        abort_unless($this->userService->needsSetup(), 404);

        try {
            $user = $this->userService->createFirstSuperAdmin($request->validated());
        } catch (Exception $e) {
            return redirect()->route('login')->withErrors(['email' => $e->getMessage()]);
        }

        Auth::login($user);
        $request->session()->regenerate();
        $user->update(['last_login_at' => now()]);

        return redirect()->route('dashboard')
            ->with('success', "Bienvenido, {$user->name}. Eres el superusuario: desde Usuarios puedes crear las cuentas de tu equipo.");
    }
}
