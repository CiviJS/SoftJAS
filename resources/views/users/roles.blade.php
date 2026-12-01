@extends('layouts.app')

@section('title', 'Roles y permisos')
@section('header', 'Administración')

@section('content')
@php
    use App\Models\User;
    $roleIcons = [
        'superadmin' => 'M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.563.563 0 00-.586 0L6.982 20.54a.562.562 0 01-.84-.61l1.285-5.386a.562.562 0 00-.182-.557l-4.204-3.602a.563.563 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z',
        'admin' => 'M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z',
        'operador' => 'M11.42 15.17L17.25 21A2.652 2.652 0 0021 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 11-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.14a4.5 4.5 0 004.486-6.336l-3.276 3.277a3.004 3.004 0 01-2.25-2.25l3.276-3.276a4.5 4.5 0 00-6.336 4.486c.091 1.076-.071 2.264-.904 2.95l-.102.085',
    ];
    $tones = ['superadmin' => 'bg-warn-50 text-warn-800 ring-warn-200', 'admin' => 'bg-brand-50 text-brand-700 ring-brand-200', 'operador' => 'bg-slate-100 text-slate-700 ring-slate-200'];
@endphp

    <x-page-header title="Roles y permisos" subtitle="Qué puede hacer cada persona según su rol. Todo lo que se registra queda con el nombre de quien lo hizo.">
        <a href="{{ route('users.index') }}" class="btn btn-secondary">Ver usuarios</a>
    </x-page-header>

    {{-- Tarjetas de rol --}}
    <div class="stagger mb-8 grid grid-cols-1 gap-4 md:grid-cols-3">
        @foreach(User::ROLES as $role => [$label, $description])
            <article class="panel flex flex-col p-5">
                <div class="flex items-center justify-between gap-3">
                    <span class="inline-flex size-10 items-center justify-center rounded-lg ring-1 ring-inset {{ $tones[$role] }}">
                        <svg class="size-5" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $roleIcons[$role] }}" /></svg>
                    </span>
                    <span class="text-sm text-slate-600 tabular">{{ $counts[$role] }} {{ $counts[$role] === 1 ? 'persona' : 'personas' }}</span>
                </div>
                <h3 class="mt-4 text-base font-semibold text-slate-900">{{ $label }}</h3>
                <p class="mt-1 text-sm text-slate-600">{{ $description }}</p>
                <p class="mt-4 border-t border-slate-100 pt-3 text-sm text-slate-700 tabular">
                    {{ collect(User::PERMISSIONS)->filter(fn ($p) => in_array($role, $p[1], true))->count() }} de {{ count(User::PERMISSIONS) }} permisos
                </p>
            </article>
        @endforeach
    </div>

    {{-- Matriz de permisos --}}
    <section class="panel overflow-hidden" aria-labelledby="matrix-title">
        <div class="panel-header">
            <h3 id="matrix-title" class="panel-title">Permisos por rol</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-xs text-slate-600">
                    <tr>
                        <th scope="col" class="px-5 py-3 text-left font-medium sm:px-6">Permiso</th>
                        @foreach(User::ROLES as $role => [$label])
                            <th scope="col" class="w-32 px-3 py-3 text-center font-medium">{{ $label }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach(User::PERMISSIONS as $key => [$description, $roles])
                        <tr class="hover:bg-slate-50/60">
                            <th scope="row" class="px-5 py-3 text-left font-normal text-slate-800 sm:px-6">{{ $description }}</th>
                            @foreach(array_keys(User::ROLES) as $role)
                                <td class="px-3 py-3 text-center">
                                    @if(in_array($role, $roles, true))
                                        <span class="inline-flex size-6 items-center justify-center rounded-full bg-ok-50 text-ok-700" title="Permitido">
                                            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                                            <span class="sr-only">Sí</span>
                                        </span>
                                    @else
                                        <span class="inline-flex size-6 items-center justify-center text-slate-300" title="No permitido">
                                            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M18 12H6" /></svg>
                                            <span class="sr-only">No</span>
                                        </span>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <div class="mt-6 grid grid-cols-1 gap-4 md:grid-cols-2">
        <div class="panel p-5">
            <h3 class="panel-title">Un solo superusuario</h3>
            <p class="mt-1 text-sm text-slate-600">Es la primera cuenta que se creó al instalar POLYMERS JAS. No puede perder su rol ni desactivarse, y es la única que crea cuentas nuevas.</p>
        </div>
        <div class="panel p-5">
            <h3 class="panel-title">Trazabilidad</h3>
            <p class="mt-1 text-sm text-slate-600">Cada ingreso, consumo, desecho, despacho, mantenimiento y ficha nueva guarda el usuario que la registró. Las anulaciones guardan quién anuló.</p>
        </div>
    </div>

@endsection
