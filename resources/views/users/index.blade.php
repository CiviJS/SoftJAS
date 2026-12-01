@extends('layouts.app')

@section('title', 'Usuarios')
@section('header', 'Administración')

@section('content')

    <x-page-header title="Usuarios" subtitle="Personas con acceso a POLYMERS JAS. Las cuentas no se eliminan: se desactivan, para que su nombre siga en el kardex.">
        <a href="{{ route('users.roles') }}" class="btn btn-ghost">Ver roles y permisos</a>
        @can('manage-users')
            <a href="{{ route('users.create') }}" class="btn btn-primary"><x-icon name="plus" /> Nuevo usuario</a>
        @endcan
    </x-page-header>

    @cannot('manage-users')
        <p class="mb-5 rounded-lg border border-slate-200 bg-white px-4 py-3 text-sm text-slate-600">
            Puedes consultar las cuentas. Solo el superusuario puede crearlas o modificarlas.
        </p>
    @endcannot

    <div class="mb-5 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <x-filter-tabs param="rol" label="Rol" :current="$filters['rol'] ?? null" :tabs="[
            '' => ['Todos', $counts['todos']],
            'superadmin' => ['Superusuario', $counts['superadmin']],
            'admin' => ['Administradores', $counts['admin']],
            'operador' => ['Operarios', $counts['operador']],
        ]" />
        <x-search-box placeholder="Nombre o correo…" :keep="['rol', 'estado']" />
    </div>

    <ul class="stagger grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-3">
        @forelse($users as $member)
            <li class="panel flex items-center gap-4 p-4 {{ $member->is_active ? '' : 'bg-slate-50' }}">
                <span class="flex size-11 shrink-0 items-center justify-center rounded-full text-sm font-semibold
                    {{ $member->is_active ? 'bg-brand-100 text-brand-800' : 'bg-slate-200 text-slate-500' }}" aria-hidden="true">
                    {{ $member->initials }}
                </span>

                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                        <p class="truncate text-sm font-semibold {{ $member->is_active ? 'text-slate-900' : 'text-slate-500' }}">{{ $member->name }}</p>
                        @if($member->id === auth()->id())
                            <span class="text-xs text-slate-500">(tú)</span>
                        @endif
                    </div>
                    <p class="truncate text-sm text-slate-600">{{ $member->email }}</p>
                    <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                        @include('users.partials.role-badge', ['role' => $member->role])
                        @unless($member->is_active)
                            <span class="badge badge-danger">Desactivado</span>
                        @endunless
                        <span class="text-xs text-slate-500">
                            {{ $member->last_login_at ? 'Último ingreso ' . $member->last_login_at->locale('es')->diffForHumans() : 'Aún no ingresa' }}
                        </span>
                    </div>
                </div>

                @can('manage-users')
                    <a href="{{ route('users.edit', $member) }}" class="btn-icon" aria-label="Editar a {{ $member->name }}" title="Editar"><x-icon name="pencil" /></a>
                @endcan
            </li>
        @empty
            <li class="empty-state">
                <p class="text-base font-semibold text-slate-900">Ningún usuario coincide</p>
                <a href="{{ route('users.index') }}" class="btn btn-secondary mt-2">Quitar filtros</a>
            </li>
        @endforelse
    </ul>

    <div class="mt-6">{{ $users->links() }}</div>

    @if($counts['inactivos'] > 0)
        <p class="mt-4 text-sm text-slate-600">
            <a href="{{ route('users.index', ['estado' => 'inactivos']) }}" class="font-medium text-brand-700 hover:underline">
                Ver {{ $counts['inactivos'] }} {{ $counts['inactivos'] === 1 ? 'cuenta desactivada' : 'cuentas desactivadas' }}
            </a>
        </p>
    @endif

@endsection
