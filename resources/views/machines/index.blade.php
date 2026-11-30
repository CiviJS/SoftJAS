@extends('layouts.app')

@section('title', 'Control de Maquinaria')
@section('header', 'Infraestructura de Planta')

@section('content')
@php
    $canCatalog = auth()->user()->can('manage-catalog');
    $machineUrl = fn ($m) => $canCatalog ? route('machines.edit', $m) : route('maintenances.index', ['maquina' => $m->id]);
    $statusMeta = [
        'activa' => ['Activa', 'badge-ok', 'bg-ok-500'],
        'mantenimiento' => ['Mantenimiento', 'badge-warn', 'bg-warn-500'],
        'inactiva' => ['Inactiva', 'badge-danger', 'bg-danger-500'],
    ];
@endphp

    <x-page-header title="Equipos de planta" subtitle="Estado, próximos vencimientos y hoja de vida de cada máquina.">
        <a href="{{ route('maintenances.create') }}" class="btn btn-secondary"><x-icon name="wrench" /> Registrar intervención</a>
        @can('manage-catalog')
            <a href="{{ route('machines.create') }}" class="btn btn-primary"><x-icon name="plus" /> Registrar máquina</a>
        @endcan
    </x-page-header>

    <div class="mb-5 flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between">
        <div class="flex flex-wrap items-center gap-2">
            <x-filter-tabs param="estado" label="Estado operativo" :current="$filters['estado'] ?? null" :tabs="[
                '' => ['Todas', $counts['todas']],
                'activa' => ['Activas', $counts['activa']],
                'mantenimiento' => ['En mantenimiento', $counts['mantenimiento']],
                'inactiva' => ['Inactivas', $counts['inactiva']],
            ]" />
            @php $onlyDue = ($filters['alerta'] ?? null) === 'vencidas'; @endphp
            <a href="{{ request()->fullUrlWithQuery(['alerta' => $onlyDue ? null : 'vencidas', 'page' => null]) }}"
                @if($onlyDue) aria-current="page" @endif
                class="inline-flex items-center gap-2 rounded-lg border px-3 py-1.5 text-sm font-medium {{ $onlyDue ? 'border-danger-200 bg-danger-50 text-danger-800' : 'border-slate-200 bg-white text-slate-700 hover:border-slate-300' }}">
                <span class="dot bg-danger-500"></span> Con algo vencido
                <span class="rounded-md bg-danger-100 px-1.5 text-xs text-danger-800 tabular">{{ $counts['vencidas'] }}</span>
            </a>
        </div>
        <x-search-box placeholder="Nombre, marca o modelo…" :keep="['estado', 'alerta']" />
    </div>

    <div class="stagger grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @forelse($machines as $machine)
            @php [$statusLabel, $statusBadge, $statusDot] = $statusMeta[$machine->status] ?? [$machine->status, 'badge-neutral', 'bg-slate-400']; @endphp
            <article class="panel flex flex-col overflow-hidden">
                {{-- Foto: alto fijo reservado (sin saltos de diseño), carga diferida y en caché un año --}}
                <a href="{{ $machineUrl($machine) }}" class="relative block aspect-[16/7] overflow-hidden bg-slate-100" tabindex="-1" aria-hidden="true">
                    @if($machine->image)
                        <img src="{{ $machine->image_url }}" alt="" width="{{ $machine->image->width }}" height="{{ $machine->image->height }}"
                            loading="lazy" decoding="async" class="absolute inset-0 size-full object-cover">
                    @else
                        <span class="flex size-full flex-col items-center justify-center gap-1 text-slate-400">
                            <x-icon name="cog" class="size-7" />
                            <span class="text-xs">Sin foto</span>
                        </span>
                    @endif
                    <span class="badge {{ $statusBadge }} absolute top-3 left-3 shadow-sm"><span class="dot {{ $statusDot }}"></span>{{ $statusLabel }}</span>
                </a>

                <div class="flex flex-1 flex-col p-4">
                    <h3 class="truncate text-base font-semibold text-slate-900 uppercase">
                        <a href="{{ $machineUrl($machine) }}" class="hover:text-brand-700 hover:underline">{{ $machine->name }}</a>
                    </h3>
                    <p class="truncate text-sm text-slate-600">
                        {{ ucfirst($machine->type ?? 'extrusora') }} · {{ $machine->brand }}{{ $machine->model ? ' ' . $machine->model : '' }}
                    </p>

                    <dl class="data-list mt-2">
                        <div>
                            <dt>Mantenimiento</dt>
                            <dd>@include('machines.partials.due-badge', ['status' => $machine->maintenance_status, 'days' => $machine->days_until_next_maintenance])</dd>
                        </div>
                        <div>
                            <dt>Cambio de aceite</dt>
                            <dd>@include('machines.partials.due-badge', ['status' => $machine->oil_status, 'days' => $machine->days_until_change_oil])</dd>
                        </div>
                    </dl>

                    <div class="mt-auto flex items-center gap-1 border-t border-slate-100 pt-3">
                        <a href="{{ route('maintenances.create', ['machine' => $machine->id]) }}" class="btn btn-ghost btn-sm"
                            aria-label="Registrar intervención para {{ $machine->name }}"><x-icon name="wrench" /> Intervención</a>

                        {{-- Cambio rápido de estado --}}
                        <form action="{{ route('machines.status', $machine) }}" method="POST" class="ml-auto flex items-center gap-1" x-data="{ s: @js($machine->status) }">
                            @csrf
                            @method('PATCH')
                            <label for="status_{{ $machine->id }}" class="sr-only">Estado de {{ $machine->name }}</label>
                            <select name="status" id="status_{{ $machine->id }}" x-model="s" class="field-input w-auto py-1 pr-8 text-xs">
                                @foreach($statusMeta as $value => [$label])
                                    <option value="{{ $value }}" @selected($machine->status === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <button type="submit" x-cloak x-show="s !== @js($machine->status)" class="btn btn-primary btn-sm"
                                aria-label="Aplicar estado a {{ $machine->name }}">Aplicar</button>
                        </form>

                        @if($canCatalog)
                            <a href="{{ route('machines.edit', $machine) }}" class="btn-icon" aria-label="Editar {{ $machine->name }}" title="Editar y hoja de vida"><x-icon name="pencil" /></a>
                        @else
                            <a href="{{ $machineUrl($machine) }}" class="btn-icon" aria-label="Hoja de vida de {{ $machine->name }}" title="Hoja de vida"><x-icon name="list" /></a>
                        @endif
                    </div>
                </div>
            </article>
        @empty
            <div class="empty-state">
                @if(collect($filters)->filter()->isNotEmpty())
                    <p class="text-base font-semibold text-slate-900">Ninguna máquina coincide</p>
                    <a href="{{ route('machines.index') }}" class="btn btn-secondary mt-2">Quitar filtros</a>
                @else
                    <p class="text-base font-semibold text-slate-900">Sin equipos registrados</p>
                    <p class="max-w-md text-sm text-slate-600">Registra cada máquina con su plan de mantenimiento para recibir alertas de vencimiento.</p>
                    @can('manage-catalog')
                        <a href="{{ route('machines.create') }}" class="btn btn-primary mt-2">Registrar primera máquina</a>
                    @endcan
                @endif
            </div>
        @endforelse
    </div>

    <div class="mt-6">{{ $machines->links() }}</div>

@endsection
