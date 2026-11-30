@extends('layouts.app')

@section('title', 'Panel de Control General')
@section('header', 'Consolidado Operativo de Planta')

@section('content')
@php
    $unitLabels = ['kg' => 'kg', 'l' => 'L', 'ml' => 'ml'];
    $machineUrl = fn ($m) => auth()->user()->can('manage-catalog') ? route('machines.edit', $m) : route('maintenances.index', ['maquina' => $m->id]);
    $pct = fn ($n) => $totalMachines > 0 ? round(($n / $totalMachines) * 100, 1) : 0;
@endphp

<div class="space-y-6">
    @php
        $hour = (int) now()->format('G');
        $greeting = $hour < 12 ? 'Buenos días' : ($hour < 19 ? 'Buenas tardes' : 'Buenas noches');
        $firstName = explode(' ', trim(auth()->user()->name))[0];
    @endphp
    <x-page-header :title="$greeting . ', ' . $firstName"
        :subtitle="'Así está la planta hoy. Entraste como ' . mb_strtolower(auth()->user()->role_label) . '.'">
        <a href="{{ route('inventory.movements.index') }}" class="btn btn-secondary"><x-icon name="list" /> Kardex</a>
        <a href="{{ route('raw-materials.create-entry') }}" class="btn btn-primary"><x-icon name="arrow-in" /> Registrar ingreso</a>
    </x-page-header>

    {{-- ═══════════════════ 1. INDICADORES ═══════════════════ --}}
    <section aria-labelledby="kpi-title">
        <h2 id="kpi-title" class="sr-only">Indicadores principales</h2>
        <dl class="stagger grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">

            <div class="panel p-5">
                <dt class="text-sm font-medium text-slate-600">Materia prima en bodega</dt>
                <dd class="mt-2 space-y-1">
                    @forelse($mpStatsByUnit as $row)
                        <p class="flex items-baseline justify-between gap-2">
                            <span class="text-2xl font-semibold tracking-tight text-slate-900 tabular">
                                {{ number_format($row->total_neto, 2, ',', '.') }}
                                <span class="text-sm font-medium text-slate-500">{{ $unitLabels[$row->unit_type] ?? $row->unit_type }}</span>
                            </span>
                            <span class="text-xs text-slate-500">{{ $row->referencias }} ref.</span>
                        </p>
                    @empty
                        <p class="text-2xl font-semibold text-slate-900">—</p>
                    @endforelse
                    <p class="pt-1 text-sm text-slate-600 tabular">{{ number_format($mpStats->total_unidades ?? 0, 0, ',', '.') }} envases físicos</p>
                </dd>
            </div>

            <div class="panel p-5">
                <dt class="text-sm font-medium text-slate-600">Producto terminado</dt>
                <dd class="mt-2">
                    <p class="text-2xl font-semibold tracking-tight text-slate-900 tabular">
                        {{ number_format($totalPtBultos, 0, ',', '.') }}
                        <span class="text-sm font-medium text-slate-500">bultos</span>
                    </p>
                    <p class="mt-1 text-sm text-slate-600">Listos en bodega de despacho</p>
                </dd>
            </div>

            <div class="panel p-5">
                <dt class="text-sm font-medium text-slate-600">Disponibilidad de planta</dt>
                <dd class="mt-2">
                    <p class="text-2xl font-semibold tracking-tight text-slate-900 tabular">{{ number_format($plantAvailability, 1, ',', '.') }}%</p>
                    <p class="mt-1 text-sm text-slate-600 tabular">{{ $activeMachines }} de {{ $totalMachines }} máquinas activas</p>
                </dd>
            </div>

            <div class="panel p-5">
                <dt class="text-sm font-medium text-slate-600">Movimientos (últimos 7 días)</dt>
                <dd class="mt-2">
                    <p class="text-2xl font-semibold tracking-tight text-slate-900 tabular">{{ $recentMovementsCount }}</p>
                    <a href="{{ route('inventory.movements.index') }}" class="mt-1 inline-block text-sm font-medium text-brand-700 hover:underline">Ver kardex</a>
                </dd>
            </div>
        </dl>
    </section>

    {{-- ═══════════════════ GRÁFICA: ÚLTIMOS 30 DÍAS ═══════════════════ --}}
    @include('dashboard.partials.flow-chart', ['monthlyFlow' => $monthlyFlow])

    {{-- ═══════════════════ 2. ALERTAS ═══════════════════ --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">

        {{-- Reposición de inventario --}}
        <section class="panel flex flex-col" aria-labelledby="restock-title">
            <div class="panel-header">
                <h2 id="restock-title" class="panel-title">Alertas de reposición</h2>
                <span class="badge {{ $criticalMaterials->isNotEmpty() ? 'badge-danger' : 'badge-ok' }}">
                    {{ $criticalMaterials->count() }} {{ $criticalMaterials->count() === 1 ? 'crítico' : 'críticos' }}
                </span>
            </div>

            <div class="flex-1 px-5 py-2 sm:px-6">
                @forelse($criticalMaterials as $material)
                    <div class="flex items-center justify-between gap-3 border-b border-slate-100 py-3 last:border-0">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-medium text-slate-900">{{ $material->name }}</p>
                            <p class="text-xs text-slate-500 tabular">Mínimo: {{ $material->min_alert_unidades }} unidades</p>
                        </div>
                        <p class="shrink-0 text-right">
                            <span class="text-base font-semibold text-danger-700 tabular">{{ $material->unidades }}</span>
                            <span class="block text-xs text-slate-500">unidades</span>
                        </p>
                    </div>
                @empty
                    <div class="flex flex-col items-center gap-2 py-10 text-center">
                        <svg class="size-6 text-ok-500" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <p class="text-sm text-slate-600">Todos los insumos están por encima de su mínimo.</p>
                    </div>
                @endforelse
            </div>

            @if($criticalMaterials->isNotEmpty())
                <div class="border-t border-slate-100 p-4">
                    <a href="{{ route('raw-materials.create-entry') }}" class="btn btn-primary w-full">Registrar ingreso de materia prima</a>
                </div>
            @endif
        </section>

        {{-- Mantenimiento --}}
        <section class="panel lg:col-span-2" aria-labelledby="maint-title">
            <div class="panel-header">
                <h2 id="maint-title" class="panel-title">Alertas de mantenimiento</h2>
                <a href="{{ route('maintenances.create') }}" class="btn btn-secondary btn-sm">Registrar intervención</a>
            </div>

            <div class="grid grid-cols-1 gap-x-6 px-5 py-4 sm:grid-cols-2 sm:px-6">
                <div>
                    <h3 class="mb-2 flex items-center gap-2 text-sm font-semibold text-danger-700">
                        <span class="dot bg-danger-500"></span> Vencidos ({{ $maquinasVencidas->count() }})
                    </h3>
                    <ul class="max-h-64 overflow-y-auto pr-1">
                        @forelse($maquinasVencidas as $maquina)
                            <li class="flex items-center justify-between gap-3 border-b border-slate-100 py-2.5 last:border-0">
                                <div class="min-w-0">
                                    <a href="{{ $machineUrl($maquina) }}" class="block truncate text-sm font-medium text-slate-900 hover:text-brand-700 hover:underline">{{ $maquina->name }}</a>
                                    <p class="text-xs text-slate-500 tabular">
                                        Último: {{ $maquina->last_maintenance_at ? $maquina->last_maintenance_at->format('d/m/Y') : 'sin registro' }}
                                    </p>
                                </div>
                                <span class="badge badge-danger tabular">
                                    {{ $maquina->days_until_next_maintenance !== null ? abs($maquina->days_until_next_maintenance) . ' d de atraso' : 'Sin historial' }}
                                </span>
                            </li>
                        @empty
                            <li class="py-3 text-sm text-slate-600">No hay equipos atrasados.</li>
                        @endforelse
                    </ul>
                </div>

                <div class="mt-5 sm:mt-0">
                    <h3 class="mb-2 flex items-center gap-2 text-sm font-semibold text-warn-800">
                        <span class="dot bg-warn-500"></span> Próximos 15 días ({{ $maquinasProximas->count() }})
                    </h3>
                    <ul class="max-h-64 overflow-y-auto pr-1">
                        @forelse($maquinasProximas as $maquina)
                            <li class="flex items-center justify-between gap-3 border-b border-slate-100 py-2.5 last:border-0">
                                <div class="min-w-0">
                                    <a href="{{ $machineUrl($maquina) }}" class="block truncate text-sm font-medium text-slate-900 hover:text-brand-700 hover:underline">{{ $maquina->name }}</a>
                                    <p class="text-xs text-slate-500 tabular">Ciclo: {{ $maquina->maintenance_frequency_days }} días</p>
                                </div>
                                <span class="badge badge-warn tabular">en {{ $maquina->days_until_next_maintenance }} d</span>
                            </li>
                        @empty
                            <li class="py-3 text-sm text-slate-600">Sin mantenimientos cercanos.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </section>
    </div>

    {{-- ═══════════════════ 3. ESTADO OPERATIVO ═══════════════════ --}}
    <section class="panel" aria-labelledby="ops-title">
        <div class="panel-header">
            <h2 id="ops-title" class="panel-title">Estado operativo de la maquinaria</h2>
            <span class="text-sm text-slate-600 tabular">{{ $totalMachines }} equipos</span>
        </div>
        <div class="space-y-4 px-5 py-5 sm:px-6">
            <div class="flex h-3 w-full overflow-hidden rounded-full bg-slate-100" role="img"
                aria-label="Distribución: {{ $activeMachines }} activas, {{ $maintenanceMachines }} en mantenimiento, {{ $inactiveMachines }} inactivas">
                <div class="h-full bg-ok-500" style="width: {{ $pct($activeMachines) }}%"></div>
                <div class="h-full bg-warn-400" style="width: {{ $pct($maintenanceMachines) }}%"></div>
                <div class="h-full bg-danger-500" style="width: {{ $pct($inactiveMachines) }}%"></div>
            </div>
            <dl class="grid grid-cols-1 gap-3 text-sm sm:grid-cols-3">
                <div class="flex items-center gap-2.5">
                    <span class="dot size-2.5 bg-ok-500"></span>
                    <dt class="text-slate-600">Activas</dt>
                    <dd class="ml-auto font-semibold text-slate-900 tabular sm:ml-0">{{ $activeMachines }}</dd>
                </div>
                <div class="flex items-center gap-2.5">
                    <span class="dot size-2.5 bg-warn-400"></span>
                    <dt class="text-slate-600">En mantenimiento</dt>
                    <dd class="ml-auto font-semibold text-slate-900 tabular sm:ml-0">{{ $maintenanceMachines }}</dd>
                </div>
                <div class="flex items-center gap-2.5">
                    <span class="dot size-2.5 bg-danger-500"></span>
                    <dt class="text-slate-600">Fuera de servicio</dt>
                    <dd class="ml-auto font-semibold text-slate-900 tabular sm:ml-0">{{ $inactiveMachines }}</dd>
                </div>
            </dl>
        </div>
    </section>

    {{-- ═══════════════════ 4. INTERVENCIONES RECIENTES ═══════════════════ --}}
    <section class="panel overflow-hidden" aria-labelledby="recent-title">
        <div class="panel-header">
            <h2 id="recent-title" class="panel-title">Intervenciones recientes</h2>
            <a href="{{ route('maintenances.index') }}" class="text-sm font-medium text-brand-700 hover:underline">Ver historial completo</a>
        </div>

        @if($recentMaintenances->isEmpty())
            <p class="px-6 py-10 text-center text-sm text-slate-600">Aún no se registran actividades de mantenimiento.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs text-slate-600">
                        <tr>
                            <th scope="col" class="px-6 py-3 font-medium">Fecha</th>
                            <th scope="col" class="px-6 py-3 font-medium">Máquina</th>
                            <th scope="col" class="px-6 py-3 font-medium">Tipo</th>
                            <th scope="col" class="px-6 py-3 font-medium">Descripción</th>
                            <th scope="col" class="px-6 py-3 font-medium">Técnico / registró</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($recentMaintenances as $maintenance)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-6 py-3.5 whitespace-nowrap text-slate-600 tabular">{{ \Carbon\Carbon::parse($maintenance->maintenance_date)->format('d/m/Y') }}</td>
                                <td class="px-6 py-3.5 font-medium whitespace-nowrap text-slate-900">{{ $maintenance->machine->name ?? 'Máquina retirada' }}</td>
                                <td class="px-6 py-3.5 whitespace-nowrap">@include('maintenances.partials.type-badge', ['type' => $maintenance->type])</td>
                                <td class="max-w-xs truncate px-6 py-3.5 text-slate-700" title="{{ $maintenance->description }}">{{ $maintenance->description }}</td>
                                <td class="px-6 py-3.5 whitespace-nowrap text-slate-600">
                                    {{ $maintenance->responsible ?? 'No asignado' }}
                                    <x-user-chip class="mt-0.5 flex" :name="$maintenance->creator->name" />
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

</div>
@endsection
