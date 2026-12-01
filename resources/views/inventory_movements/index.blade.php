@extends('layouts.app')

@section('title', 'Kardex de Inventario')
@section('header', 'Kardex de Inventario')

@section('content')
@php
    use App\Models\InventoryMovement;
    use App\Models\Product;

    $unitLabels = ['kg' => 'kg', 'l' => 'L', 'ml' => 'ml'];
    $canAnnul = auth()->user()->can('annul-movements');
    $quickActions = [
        ['arrow-in', 'Ingreso de MP', 'Llega materia prima', route('raw-materials.create-entry'), 'text-ok-700'],
        ['arrow-out', 'Consumo de MP', 'Sale a producción', route('inventory.movements.create', ['tipo' => 'salida_mp']), 'text-warn-800'],
        ['factory', 'Producción', 'Entra producto terminado', route('inventory.movements.create', ['tipo' => 'entrada_pt']), 'text-ok-700'],
        ['truck', 'Despacho', 'Sale a un cliente', route('inventory.movements.create', ['tipo' => 'salida_pt']), 'text-warn-800'],
        ['trash', 'Desecho', 'Material dañado o perdido', route('raw-materials.create-disposal'), 'text-danger-700'],
    ];

    $today = now()->startOfDay();
    $dayLabel = function ($date) use ($today) {
        $d = \Carbon\Carbon::parse($date)->startOfDay();
        if ($d->equalTo($today)) return 'Hoy';
        if ($d->equalTo($today->copy()->subDay())) return 'Ayer';
        return ucfirst($d->locale('es')->isoFormat('dddd D [de] MMMM'));
    };
    $groupedByDay = $movements->getCollection()->groupBy(fn ($m) => $m->movement_date?->toDateString());
@endphp

    <x-page-header title="Kardex de movimientos"
        subtitle="Todo lo que entra y sale de bodega, día por día. Anular revierte el stock y deja el registro tachado." />

    {{-- ─── Registrar: accesos rápidos ─── --}}
    <section aria-labelledby="quick-title" class="mb-6">
        <h3 id="quick-title" class="mb-2 text-sm font-medium text-slate-600">Registrar</h3>
        <div class="-mx-4 flex gap-2 overflow-x-auto px-4 pb-1 sm:mx-0 sm:grid sm:grid-cols-3 sm:overflow-visible sm:px-0 lg:grid-cols-5">
            @foreach($quickActions as [$icon, $label, $hint, $url, $color])
                <a href="{{ $url }}" class="panel group flex shrink-0 items-center gap-3 p-2.5 pr-4 transition-colors hover:border-brand-300 hover:bg-brand-50/40 sm:p-3">
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-slate-50 ring-1 ring-slate-200 ring-inset {{ $color }} group-hover:bg-white">
                        <x-icon :name="$icon" class="size-5" />
                    </span>
                    <span class="min-w-0">
                        <span class="block text-sm font-semibold whitespace-nowrap text-slate-900 sm:truncate">{{ $label }}</span>
                        <span class="hidden truncate text-xs text-slate-500 sm:block">{{ $hint }}</span>
                    </span>
                </a>
            @endforeach
        </div>
    </section>

    {{-- ─── Kardex de un solo ítem ─── --}}
    @if($item)
        @php $isProductItem = $item instanceof Product; @endphp
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-brand-200 bg-brand-50 px-4 py-3">
            <div>
                <p class="text-sm text-brand-800">Kardex de</p>
                <p class="text-base font-semibold text-slate-900">{{ $item->name }}
                    <span class="ml-1 text-sm font-normal text-slate-600 tabular">
                        · stock actual {{ number_format($isProductItem ? $item->stock_bultos : $item->unidades, 0, ',', '.') }} {{ $isProductItem ? 'bultos' : 'uds' }}
                    </span>
                </p>
            </div>
            <a href="{{ route('inventory.movements.index') }}" class="btn btn-secondary btn-sm"><x-icon name="x" /> Ver todos los movimientos</a>
        </div>
    @endif

    {{-- ─── Filtros ─── --}}
    <div class="mb-4 flex flex-col gap-3">
        <x-filter-tabs param="grupo" label="Tipo de movimiento" :current="$filters['grupo'] ?? null" :tabs="[
            '' => ['Todos', $counts['todos']],
            'entradas' => ['Entradas', $counts['entradas']],
            'salidas' => ['Salidas', $counts['salidas']],
            'desechos' => ['Desechos', $counts['desechos']],
            'anulados' => ['Anulados', $counts['anulados']],
        ]" />

        <x-search-box placeholder="Material, producto, cliente…" :keep="['grupo', 'material', 'producto']">
            <div class="flex items-center gap-2">
                <label for="desde" class="sr-only">Desde</label>
                <input type="date" id="desde" name="desde" value="{{ request('desde') }}" max="{{ now()->toDateString() }}" class="field-input w-auto py-2 font-data" title="Desde">
                <span class="text-sm text-slate-500" aria-hidden="true">a</span>
                <label for="hasta" class="sr-only">Hasta</label>
                <input type="date" id="hasta" name="hasta" value="{{ request('hasta') }}" max="{{ now()->toDateString() }}" class="field-input w-auto py-2 font-data" title="Hasta">
            </div>
        </x-search-box>
    </div>

    {{-- ─── Línea de tiempo por día ─── --}}
    @forelse($groupedByDay as $date => $dayMovements)
        <section class="mb-5" aria-labelledby="day-{{ $date }}">
            <div class="mb-2 flex items-baseline justify-between gap-3 px-1">
                <h3 id="day-{{ $date }}" class="text-sm font-semibold text-slate-800">
                    {{ $dayLabel($date) }}
                    @if(in_array($dayLabel($date), ['Hoy', 'Ayer'], true))
                        <span class="font-normal text-slate-500 tabular">· {{ \Carbon\Carbon::parse($date)->format('d/m/Y') }}</span>
                    @endif
                </h3>
                <span class="text-xs text-slate-500">{{ $dayMovements->count() }} {{ $dayMovements->count() === 1 ? 'movimiento' : 'movimientos' }}</span>
            </div>

            <ul class="panel stagger divide-y divide-slate-100">
                @foreach($dayMovements as $movement)
                    @php
                        $annulled = $movement->trashed();
                        $isProduct = $movement->movable instanceof Product;
                        $inbound = $movement->isInbound();
                        $neto = $movement->net_amount;
                        $byWeight = !$isProduct && $movement->isByWeight();
                        $netLabel = number_format($neto, 2, ',', '.') . ' ' . ($unitLabels[$movement->movable->unit_type ?? ''] ?? '');
                        $unit = $isProduct ? 'bultos' : 'uds';
                        $itemParam = $isProduct ? ['producto' => $movement->movable_id] : ['material' => $movement->movable_id];
                    @endphp
                    <li class="flex items-start gap-3 px-4 py-3 sm:items-center sm:px-5 {{ $annulled ? 'bg-slate-50/70' : '' }}">
                        @include('inventory_movements.partials.type-icon', ['type' => $movement->type, 'annulled' => $annulled])

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                <a href="{{ route('inventory.movements.index', $itemParam) }}"
                                    class="truncate text-sm font-semibold hover:underline {{ $annulled ? 'text-slate-500 line-through' : 'text-slate-900' }}"
                                    title="Ver el kardex de este ítem">{{ $movement->movable->name ?? 'Registro eliminado' }}</a>
                                @if($movement->reason)
                                    <span class="badge badge-danger">{{ $movement->reason_label }}</span>
                                @endif
                                @if($annulled)
                                    <span class="badge badge-neutral">Anulado {{ $movement->deleted_at->format('d/m') }}</span>
                                @endif
                            </div>
                            <p class="mt-0.5 truncate text-sm text-slate-600">
                                {{ $movement->type_label }}
                                @unless($movement->type === 'desecho_mp')
                                    · {{ $inbound ? 'desde' : 'hacia' }} {{ $movement->destination_or_source }}
                                @endunless
                            </p>
                            @if($movement->notes)
                                <p class="mt-0.5 line-clamp-1 text-xs text-slate-500" title="{{ $movement->notes }}">{{ $movement->notes }}</p>
                            @endif
                            {{-- Trazabilidad: quién registró y, si aplica, quién anuló --}}
                            <div class="mt-1.5 flex flex-wrap items-center gap-x-4 gap-y-1">
                                <x-user-chip :name="$movement->registered_by" :when="$movement->created_at" verb="Registró" />
                                @if($annulled)
                                    <x-user-chip :name="$movement->annuller->name" :when="$movement->deleted_at" verb="Anuló" />
                                @endif
                            </div>
                        </div>

                        <div class="shrink-0 text-right">
                            @if($byWeight)
                                {{-- Ingreso por peso: el dato contable es el neto exacto; los bultos son referencia --}}
                                <p class="text-sm font-semibold tabular {{ $annulled ? 'text-slate-400 line-through' : 'text-slate-900' }}">
                                    {{ $inbound ? '+' : '−' }}{{ $netLabel }}
                                </p>
                                <p class="text-xs text-slate-500 tabular" title="Registrado por peso total">
                                    por peso{{ $movement->cantidad > 0 ? ' · ≈ ' . number_format($movement->cantidad, 0, ',', '.') . ' ' . $unit : ' · bulto abierto' }}
                                </p>
                            @else
                                <p class="text-sm font-semibold tabular {{ $annulled ? 'text-slate-400 line-through' : 'text-slate-900' }}">
                                    {{ $inbound ? '+' : '−' }}{{ number_format($movement->cantidad, 0, ',', '.') }}
                                    <span class="font-normal text-slate-500">{{ $unit }}</span>
                                </p>
                                @if(!$isProduct && $neto > 0)
                                    <p class="text-xs text-slate-500 tabular">{{ $netLabel }}</p>
                                @endif
                            @endif
                        </div>

                        <div class="w-9 shrink-0">
                            @if(!$annulled && $canAnnul)
                                <form action="{{ route('inventory.movements.annul', $movement) }}" method="POST"
                                    data-confirm="¿Anular este movimiento? El stock de «{{ $movement->movable->name ?? 'el registro' }}» se revertirá.">
                                    @csrf
                                    <button type="submit" class="btn-icon hover:bg-danger-50 hover:text-danger-700"
                                        aria-label="Anular movimiento de {{ $movement->movable->name ?? 'registro' }}" title="Anular">
                                        <x-icon name="undo" />
                                    </button>
                                </form>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    @empty
        <div class="empty-state">
            <p class="text-base font-semibold text-slate-900">
                {{ collect($filters)->filter()->isNotEmpty() ? 'Ningún movimiento coincide con el filtro' : 'Sin movimientos todavía' }}
            </p>
            <p class="max-w-md text-sm text-slate-600">
                {{ collect($filters)->filter()->isNotEmpty() ? 'Prueba con otro tipo, otra fecha o limpia la búsqueda.' : 'Usa los accesos de "Registrar" para cargar el primer ingreso, consumo, producción, despacho o desecho.' }}
            </p>
            @if(collect($filters)->filter()->isNotEmpty())
                <a href="{{ route('inventory.movements.index') }}" class="btn btn-secondary mt-2">Quitar filtros</a>
            @endif
        </div>
    @endforelse

    <div class="mt-6">{{ $movements->links() }}</div>

@endsection
