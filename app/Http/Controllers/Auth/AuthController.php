<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\UserService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(protected UserService $userService)
    {
    }

    public function showLogin(): View|RedirectResponse
    {
        // Primer acceso: todavía no hay usuarios -> crear el superusuario
        if ($this->userService->needsSetup()) {
            return redirect()->route('setup');
        }

        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $remember = $request->boolean('remember');
        $credentials = $request->only('email', 'password') + ['is_active' => true];

        if (!Auth::attempt($credentials, $remember)) {
            // Auditoría: registrar intentos fallidos sin guardar la contraseña
            Log::warning('Login fallido', ['email' => $request->input('email'), 'ip' => $request->ip()]);

            // Mensaje genérico: no revela si el correo existe o si la cuenta está desactivada
            throw ValidationException::withMessages([
                'email' => 'El correo o la contraseña no son correctos.',
            ]);
        }

        // Previene fijación de sesión
        $request->session()->regenerate();
        $request->user()->update(['last_login_at' => now()]);

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
