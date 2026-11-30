@extends('layouts.app')

@section('title', 'Inventario de Materia Prima')
@section('header', 'Control de Materia Prima')

@section('content')
@php
    $unitLabels = ['kg' => 'kg', 'l' => 'L', 'ml' => 'ml'];
    $estado = $filters['estado'] ?? null;
@endphp

    <x-page-header title="Bodega de materia prima"
        subtitle="Existencias por material. Lo crítico aparece primero.">
        <a href="{{ route('raw-materials.create-disposal') }}" class="btn btn-ghost text-danger-700 hover:bg-danger-50"><x-icon name="trash" /> Desechar</a>
        @can('manage-catalog')
            <a href="{{ route('raw-materials.create') }}" class="btn btn-secondary"><x-icon name="plus" /> Nuevo material</a>
        @endcan
        <a href="{{ route('raw-materials.create-entry') }}" class="btn btn-primary"><x-icon name="arrow-in" /> Registrar ingreso</a>
    </x-page-header>

    {{-- Filtros --}}
    <div class="mb-5 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <x-filter-tabs param="estado" label="Estado del stock" :current="$estado" :tabs="[
            '' => ['Todos', $summary['total']],
            'criticos' => ['Críticos', $summary['criticos']],
            'estables' => ['Estables', $summary['total'] - $summary['criticos']],
        ]" />

        <x-search-box placeholder="Buscar material o marca…" :keep="['estado', 'tipo']">
            <label for="tipo" class="sr-only">Clasificación</label>
            <select name="tipo" id="tipo" class="field-input w-auto py-2" onchange="this.form.requestSubmit()">
                <option value="">Todas las clasificaciones</option>
                @foreach($typeMaterials as $type)
                    <option value="{{ $type->id }}" @selected(($filters['tipo'] ?? null) == $type->id)>{{ $type->name }}</option>
                @endforeach
            </select>
        </x-search-box>
    </div>

    <div class="stagger grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
        @forelse($materials as $material)
            @php
                $critical = $material->unidades <= $material->min_alert_unidades;
                $low = !$critical && $material->unidades <= $material->min_alert_unidades * 2;
                // Barra: 100% = 3 veces el mínimo (zona cómoda)
                $level = min(100, (int) round($material->unidades / max(1, $material->min_alert_unidades * 3) * 100));
                $minMark = min(100, (int) round(100 / 3));
                $barColor = $critical ? 'bg-danger-500' : ($low ? 'bg-warn-400' : 'bg-ok-500');
                $unit = $unitLabels[$material->unit_type] ?? $material->unit_type;
            @endphp
            <article class="panel flex flex-col p-5">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h3 class="truncate text-base font-semibold text-slate-900">{{ $material->name }}</h3>
                        <p class="truncate text-sm text-slate-600">
                            {{ $material->brand ?: 'Genérico' }}@if($material->typeMaterial) · {{ $material->typeMaterial->name }}@endif
                        </p>
                    </div>
                    @if($critical)
                        <span class="badge badge-danger"><span class="dot bg-danger-500"></span>Crítico</span>
                    @elseif($low)
                        <span class="badge badge-warn"><span class="dot bg-warn-500"></span>Bajo</span>
                    @else
                        <span class="badge badge-ok"><span class="dot bg-ok-500"></span>Estable</span>
                    @endif
                </div>

                {{-- Cifra principal + nivel --}}
                <div class="mt-4 flex items-end justify-between gap-3">
                    <p>
                        <span class="text-2xl font-semibold tracking-tight text-slate-900 tabular">{{ number_format($material->unidades, 0, ',', '.') }}</span>
                        <span class="text-sm text-slate-600">uds</span>
                    </p>
                    <p class="text-right text-sm text-slate-600 tabular">
                        {{ number_format($material->stock_total, 2, ',', '.') }} {{ $unit }}
                        <span class="block text-xs text-slate-500">{{ rtrim(rtrim(number_format($material->volumen_unitario, 2, ',', '.'), '0'), ',') }} {{ $unit }} c/u</span>
                    </p>
                </div>
                <div class="relative mt-2 h-2 rounded-full bg-slate-100" role="img"
                    aria-label="Nivel de stock: {{ $material->unidades }} unidades, mínimo {{ $material->min_alert_unidades }}">
                    <div class="meter-fill h-full rounded-full {{ $barColor }}" style="width: {{ max($level, $material->unidades > 0 ? 3 : 0) }}%"></div>
                    {{-- Marca del mínimo --}}
                    <span class="absolute -top-0.5 h-3 w-0.5 rounded bg-slate-400" style="left: {{ $minMark }}%" aria-hidden="true"></span>
                </div>
                <p class="mt-1.5 text-xs text-slate-500 tabular">Mínimo {{ $material->min_alert_unidades }} uds</p>

                {{-- Acciones --}}
                <div class="mt-4 flex items-center gap-1 border-t border-slate-100 pt-3">
                    <a href="{{ route('raw-materials.create-entry', ['material' => $material->id]) }}" class="btn btn-ghost btn-sm text-ok-800 hover:bg-ok-50"
                        aria-label="Registrar ingreso de {{ $material->name }}"><x-icon name="arrow-in" /> Ingreso</a>
                    @if($material->unidades > 0)
                        <a href="{{ route('raw-materials.create-disposal', ['material' => $material->id]) }}" class="btn btn-ghost btn-sm text-danger-700 hover:bg-danger-50"
                            aria-label="Desechar {{ $material->name }}"><x-icon name="trash" /> Desechar</a>
                    @endif
                    <span class="ml-auto flex items-center">
                        <a href="{{ route('inventory.movements.index', ['material' => $material->id]) }}" class="btn-icon"
                            aria-label="Kardex de {{ $material->name }}" title="Ver movimientos"><x-icon name="list" /></a>
                        @can('manage-catalog')
                            <a href="{{ route('raw-materials.edit', $material) }}" class="btn-icon"
                                aria-label="Editar {{ $material->name }}" title="Editar ficha"><x-icon name="pencil" /></a>
                        @endcan
                    </span>
                </div>
            </article>
        @empty
            <div class="empty-state">
                @if(collect($filters)->filter()->isNotEmpty())
                    <p class="text-base font-semibold text-slate-900">Ningún material coincide</p>
                    <p class="text-sm text-slate-600">Cambia la búsqueda o la clasificación.</p>
                    <a href="{{ route('raw-materials.index') }}" class="btn btn-secondary mt-2">Quitar filtros</a>
                @else
                    <p class="text-base font-semibold text-slate-900">Aún no hay materias primas</p>
                    <p class="max-w-md text-sm text-slate-600">Crea primero la ficha del material (nombre, unidad y contenido por envase) y luego registra su ingreso a bodega.</p>
                    @can('manage-catalog')
                        <a href="{{ route('raw-materials.create') }}" class="btn btn-primary mt-2">Crear primer material</a>
                    @endcan
                @endif
            </div>
        @endforelse
    </div>

    <div class="mt-6">{{ $materials->links() }}</div>

@endsection
