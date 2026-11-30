<?php

namespace App\Services;

use App\Models\User;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Administración de usuarios.
 *
 * Reglas:
 *  - Existe un solo superusuario: el primero que se crea (configuración inicial o UserSeeder).
 *    No se puede crear otro, ni cambiarle el rol, ni desactivarlo.
 *  - Los usuarios no se eliminan: su nombre queda en el kardex y en las hojas de vida. Se desactivan.
 */
class UserService
{
    public function needsSetup(): bool
    {
        return !User::query()->exists();
    }

    /** Crea el superusuario en el primer acceso. Falla si ya existe cualquier usuario. */
    public function createFirstSuperAdmin(array $data): User
    {
        // Lock: dos navegadores enviando la configuración a la vez no crean dos superusuarios
        return Cache::lock('setup:first-user', 10)->block(5, function () use ($data) {
            return DB::transaction(function () use ($data) {
                if (User::query()->exists()) {
                    throw new Exception('El sistema ya fue configurado. Inicia sesión.');
                }

                return User::create([
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'password' => Hash::make($data['password']),
                    'role' => User::SUPERADMIN,
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]);
            });
        });
    }

    public function getPaginated(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = User::query();

        if (!empty($filters['q'])) {
            $term = '%' . $filters['q'] . '%';
            $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('email', 'like', $term));
        }
        if (!empty($filters['rol'])) {
            $query->where('role', $filters['rol']);
        }
        if (($filters['estado'] ?? null) === 'inactivos') {
            $query->where('is_active', false);
        }

        // Superusuario primero, luego por nombre
        return $query->orderByRaw("CASE WHEN role = 'superadmin' THEN 0 WHEN role = 'admin' THEN 1 ELSE 2 END")
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function getRoleCounts(): array
    {
        $counts = User::query()->where('is_active', true)
            ->selectRaw('role, COUNT(*) as total')->groupBy('role')->pluck('total', 'role');

        return collect(User::ROLES)->keys()->mapWithKeys(fn ($r) => [$r => (int) ($counts[$r] ?? 0)])->all()
            + ['inactivos' => User::where('is_active', false)->count(), 'todos' => User::count()];
    }

    public function createUser(array $data): User
    {
        if (($data['role'] ?? null) === User::SUPERADMIN) {
            throw new Exception('Solo puede existir un superusuario.');
        }

        return User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => $data['role'],
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
    }

    public function updateUser(User $user, array $data): User
    {
        $changes = [
            'name' => $data['name'],
            'email' => $data['email'],
        ];

        if ($user->isSuperAdmin()) {
            // El superusuario conserva su rol y nunca se desactiva
            if (isset($data['role']) && $data['role'] !== User::SUPERADMIN) {
                throw new Exception('El rol del superusuario no se puede cambiar.');
            }
            if (array_key_exists('is_active', $data) && !$data['is_active']) {
                throw new Exception('El superusuario no se puede desactivar.');
            }
        } else {
            if (($data['role'] ?? null) === User::SUPERADMIN) {
                throw new Exception('Solo puede existir un superusuario.');
            }
            $changes['role'] = $data['role'];
            $changes['is_active'] = (bool) ($data['is_active'] ?? true);
        }

        if (!empty($data['password'])) {
            $changes['password'] = Hash::make($data['password']);
        }

        $user->update($changes);

        return $user;
    }

    public function changeOwnPassword(User $user, string $current, string $new): void
    {
        if (!Hash::check($current, $user->password)) {
            throw new Exception('La contraseña actual no es correcta.');
        }

        $user->update(['password' => Hash::make($new)]);
    }
}
