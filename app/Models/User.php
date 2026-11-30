<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const SUPERADMIN = 'superadmin';
    public const ADMIN = 'admin';
    public const OPERADOR = 'operador';

    /** Roles: [etiqueta, descripción] */
    public const ROLES = [
        self::SUPERADMIN => ['Superusuario', 'Dueño de la cuenta. Es el primer usuario creado y el único que administra usuarios.'],
        self::ADMIN => ['Administrador', 'Jefatura de planta: gestiona el catálogo, las máquinas y puede anular movimientos.'],
        self::OPERADOR => ['Operario', 'Trabajo diario en planta: registra movimientos, desechos y mantenimientos.'],
    ];

    /**
     * Permisos → roles que los tienen. Fuente única: alimenta los Gates
     * (AppServiceProvider), los middleware "can:" de las rutas y la vista de Roles.
     */
    public const PERMISSIONS = [
        'operate' => ['Registrar ingresos, consumos, producción, despachos y desechos', [self::SUPERADMIN, self::ADMIN, self::OPERADOR]],
        'register-maintenance' => ['Registrar mantenimientos y cambiar el estado de las máquinas', [self::SUPERADMIN, self::ADMIN, self::OPERADOR]],
        'manage-catalog' => ['Crear y editar materiales, clasificaciones, productos y máquinas', [self::SUPERADMIN, self::ADMIN]],
        'annul-movements' => ['Anular movimientos del kardex', [self::SUPERADMIN, self::ADMIN]],
        'view-users' => ['Ver usuarios y roles', [self::SUPERADMIN, self::ADMIN]],
        'manage-users' => ['Crear, editar y desactivar usuarios', [self::SUPERADMIN]],
    ];

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'is_active',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'last_login_at' => 'datetime',
        'password' => 'hashed',
        'is_active' => 'boolean',
    ];

    public function isSuperAdmin(): bool
    {
        return $this->role === self::SUPERADMIN;
    }

    public function hasPermission(string $permission): bool
    {
        return $this->is_active && in_array($this->role, self::PERMISSIONS[$permission][1] ?? [], true);
    }

    public function getRoleLabelAttribute(): string
    {
        return self::ROLES[$this->role][0] ?? ucfirst((string) $this->role);
    }

    public function getInitialsAttribute(): string
    {
        $parts = preg_split('/\s+/', trim($this->name)) ?: [];
        $initials = mb_substr($parts[0] ?? '?', 0, 1) . mb_substr($parts[1] ?? '', 0, 1);

        return mb_strtoupper($initials ?: '?');
    }
}
