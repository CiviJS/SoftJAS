@extends('layouts.app')

@section('title', 'Historial de Mantenimientos')
@section('header', 'Hojas de Vida · Maquinaria')

@section('content')
@php
    $typeTone = [
        'Preventivo' => 'bg-info-50 text-info-800 ring-info-200',
        'Correctivo' => 'bg-danger-50 text-danger-700 ring-danger-200',
        'Calibracion' => 'bg-brand-50 text-brand-700 ring-brand-200',
        'Otro' => 'bg-slate-50 text-slate-600 ring-slate-200',
    ];
    $byMonth = $maintenances->getCollection()->groupBy(fn ($m) => \Carbon\Carbon::parse($m->maintenance_date)->format('Y-m'));
@endphp

    <x-page-header title="Bitácora de soporte técnico" subtitle="Reparaciones, calibraciones y mantenimientos de todos los equipos.">
        <a href="{{ route('maintenances.create', array_filter(['machine' => $filters['maquina'] ?? null])) }}" class="btn btn-primary"><x-icon name="wrench" /> Registrar intervención</a>
    </x-page-header>

    <div class="mb-5 flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between">
        <x-filter-tabs param="tipo" label="Tipo de tarea" :current="$filters['tipo'] ?? null" :tabs="[
            '' => ['Todos', $counts['todos'] ?? 0],
            'Preventivo' => ['Preventivos', $counts['Preventivo'] ?? 0],
            'Correctivo' => ['Correctivos', $counts['Correctivo'] ?? 0],
            'Calibracion' => ['Calibraciones', $counts['Calibracion'] ?? 0],
            'Otro' => ['Otros', $counts['Otro'] ?? 0],
        ]" />

        <x-search-box placeholder="Buscar en descripción o técnico…" :keep="['tipo', 'maquina']">
            <label for="maquina" class="sr-only">Máquina</label>
            <select name="maquina" id="maquina" class="field-input w-auto py-2" onchange="this.form.requestSubmit()">
                <option value="">Todas las máquinas</option>
                @foreach($machines as $m)
                    <option value="{{ $m->id }}" @selected(($filters['maquina'] ?? null) == $m->id)>{{ $m->name }}</option>
                @endforeach
            </select>
        </x-search-box>
    </div>

    @forelse($byMonth as $month => $items)
        <section class="mb-5" aria-labelledby="month-{{ $month }}">
            <h3 id="month-{{ $month }}" class="mb-2 px-1 text-sm font-semibold text-slate-800">
                {{ ucfirst(\Carbon\Carbon::createFromFormat('Y-m', $month)->locale('es')->isoFormat('MMMM YYYY')) }}
                <span class="font-normal text-slate-500">· {{ $items->count() }}</span>
            </h3>

            <ul class="panel stagger divide-y divide-slate-100">
                @foreach($items as $item)
                    @php $date = \Carbon\Carbon::parse($item->maintenance_date); @endphp
                    <li class="flex gap-3 px-4 py-3.5 sm:px-5">
                        {{-- Fecha compacta --}}
                        <div class="w-11 shrink-0 text-center">
                            <p class="text-lg leading-none font-semibold text-slate-900 tabular">{{ $date->format('d') }}</p>
                            <p class="mt-0.5 text-xs text-slate-500">{{ $date->locale('es')->isoFormat('ddd') }}</p>
                        </div>

                        <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-lg ring-1 ring-inset {{ $typeTone[$item->type] ?? $typeTone['Otro'] }}">
                            <x-icon name="wrench" class="size-4" />
                        </span>

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                @if($item->machine && !$item->machine->trashed())
                                    <a href="{{ auth()->user()->can('manage-catalog') ? route('machines.edit', $item->machine) : route('maintenances.index', ['maquina' => $item->machine->id]) }}" class="text-sm font-semibold text-slate-900 uppercase hover:underline">{{ $item->machine->name }}</a>
                                @else
                                    <span class="text-sm font-semibold text-slate-500 uppercase">{{ $item->machine->name ?? 'Máquina retirada' }}</span>
                                @endif
                                @include('maintenances.partials.type-badge', ['type' => $item->type])
                                @foreach($item->rawMaterials as $oil)
                                    <span class="badge badge-neutral">Aceite × {{ $oil->pivot->cantidad_usada }}</span>
                                @endforeach
                            </div>
                            <p class="mt-1 line-clamp-2 text-sm text-slate-700" title="{{ $item->description }}">{{ $item->description }}</p>
                            <p class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500">
                                <span>Técnico: <span class="text-slate-700">{{ $item->responsible ?? 'Sin responsable' }}</span></span>
                                <x-user-chip :name="$item->creator->name" :when="$item->created_at" verb="Registró" />
                            </p>
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    @empty
        <div class="empty-state">
            @if(collect($filters)->filter()->isNotEmpty())
                <p class="text-base font-semibold text-slate-900">Ninguna intervención coincide</p>
                <a href="{{ route('maintenances.index') }}" class="btn btn-secondary mt-2">Quitar filtros</a>
            @else
                <p class="text-base font-semibold text-slate-900">Sin mantenimientos registrados</p>
                <p class="max-w-md text-sm text-slate-600">Cada intervención alimenta la hoja de vida del equipo y reinicia sus alertas.</p>
                <a href="{{ route('maintenances.create') }}" class="btn btn-primary mt-2">Registrar primera intervención</a>
            @endif
        </div>
    @endforelse

    <div class="mt-6">{{ $maintenances->links() }}</div>

@endsection
