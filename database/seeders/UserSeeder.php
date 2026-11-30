<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Crea el super administrador inicial a partir de variables de entorno.
 *
 *  ADMIN_NAME, ADMIN_EMAIL, ADMIN_PASSWORD (ver .env.example y config/app.php 'admin')
 *
 * - Idempotente: si el usuario ya existe NO se toca (no resetea su contraseña en cada despliegue).
 * - Sin contraseñas fijas en el código: si ADMIN_PASSWORD está vacío se genera una aleatoria
 *   y se imprime UNA sola vez en la consola del despliegue.
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('app.admin.email', 'admin@planta.com');

        if (User::where('email', $email)->exists()) {
            $this->command?->info("Administrador {$email} ya existe: no se modifica.");
            return;
        }

        // Si ya hay un superusuario (por ejemplo, creado en la pantalla de primer acceso), no se crea otro
        if (User::where('role', User::SUPERADMIN)->exists()) {
            $this->command?->info('Ya existe un superusuario: no se crea otro.');
            return;
        }

        $password = (string) config('app.admin.password', '');
        $generated = false;

        if ($password === '') {
            $password = Str::password(16);
            $generated = true;
        }

        User::create([
            'name' => config('app.admin.name', 'Administrador Planta'),
            'email' => $email,
            'password' => Hash::make($password),
            'role' => User::SUPERADMIN,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        if ($generated) {
            $this->command?->warn("Administrador creado: {$email}");
            $this->command?->warn("Contraseña generada (cópiala ahora, no se volverá a mostrar): {$password}");
        } else {
            $this->command?->info("Administrador creado: {$email}");
        }
    }
}
