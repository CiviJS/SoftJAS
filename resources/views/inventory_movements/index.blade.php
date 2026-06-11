@extends('layouts.app')

@section('title', 'Historial de Movimientos')
@section('header', 'Auditoría de Inventario')

@section('content')

{{-- ─── Encabezado ──────────────────────────────────────────────────── --}}
<div class="flex items-start justify-between mb-6">
    <div>
        <h2 class="text-xl font-semibold text-slate-800">Kardex de Movimientos</h2>
        <p class="text-sm text-slate-500 mt-0.5">Registro detallado de entradas y salidas de la planta</p>
    </div>
    <a href="{{ route('inventory.movements.create') }}"
       class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-semibold text-white bg-indigo-600 rounded-xl hover:bg-indigo-700 active:scale-95 transition-all shadow-md shadow-indigo-500/20 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M7 16V4m0 0L3 8m4-4l4 4m6 0v12m0 0l4-4m-4 4l-4-4" />
        </svg>
        Registrar Movimiento
    </a>
</div>

{{-- ─── Tabla ───────────────────────────────────────────────────────── --}}
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left">

            {{-- Cabecera --}}
            <thead>
                <tr class="border-b border-slate-200 bg-slate-50">
                    <th class="px-5 py-3.5 text-xs font-semibold text-slate-500 uppercase tracking-widest whitespace-nowrap">Fecha</th>
                    <th class="px-5 py-3.5 text-xs font-semibold text-slate-500 uppercase tracking-widest">Tipo</th>
                    <th class="px-5 py-3.5 text-xs font-semibold text-slate-500 uppercase tracking-widest">Ítem / Recurso</th>
                    <th class="px-5 py-3.5 text-xs font-semibold text-slate-500 uppercase tracking-widest text-right">Cantidad</th>
                    <th class="px-5 py-3.5 text-xs font-semibold text-slate-500 uppercase tracking-widest">Origen / Destino</th>
                    <th class="px-5 py-3.5 text-xs font-semibold text-slate-500 uppercase tracking-widest">Notas</th>
                    <th class="px-5 py-3.5 text-xs font-semibold text-slate-500 uppercase tracking-widest text-center">Acciones</th>
                </tr>
            </thead>

            {{-- Cuerpo --}}
            <tbody class="divide-y divide-slate-100">
                @forelse($movements as $movement)
                    <tr class="{{ $movement->is_annuled ? 'opacity-50 bg-slate-50/80' : 'hover:bg-slate-50/60' }} transition-colors duration-100">

                        {{-- Fecha --}}
                        <td class="px-5 py-3.5 whitespace-nowrap">
                            <span class="text-xs font-data font-medium text-slate-600">
                                {{ \Carbon\Carbon::parse($movement->movement_date)->format('d/m/Y') }}
                            </span>
                        </td>

                        {{-- Tipo / badge --}}
                        <td class="px-5 py-3.5 whitespace-nowrap">
                            @if($movement->is_annuled)
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold bg-slate-200 text-slate-600 line-through">
                                    Anulado
                                </span>
                            @elseif($movement->type === 'entrada_mp')
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200/70">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 flex-shrink-0"></span>
                                    Entrada MP
                                </span>
                            @elseif($movement->type === 'salida_mp')
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200/70">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500 flex-shrink-0"></span>
                                    Consumo MP
                                </span>
                            @elseif($movement->type === 'entrada_pt')
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-200/70">
                                    <span class="w-1.5 h-1.5 rounded-full bg-blue-500 flex-shrink-0"></span>
                                    Producción PT
                                </span>
                            @elseif($movement->type === 'salida_pt')
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200/70">
                                    <span class="w-1.5 h-1.5 rounded-full bg-rose-500 flex-shrink-0"></span>
                                    Despacho PT
                                </span>
                            @endif
                        </td>

                        {{-- Ítem --}}
                        <td class="px-5 py-3.5">
                            @if($movement->rawMaterial)
                                <span class="text-sm font-medium text-slate-700 {{ $movement->is_annuled ? 'line-through' : '' }}">
                                    {{ $movement->rawMaterial->name }}
                                </span>
                            @elseif($movement->product)
                                <div class="{{ $movement->is_annuled ? 'line-through' : '' }}">
                                    <span class="text-sm font-medium text-slate-700">{{ $movement->product->name }}</span>
                                    <span class="ml-1.5 text-xs text-slate-400 font-data">{{ $movement->product->specification }}</span>
                                </div>
                            @endif
                        </td>

                        {{-- Cantidad --}}
                        <td class="px-5 py-3.5 text-right whitespace-nowrap">
                            <div class="flex flex-col items-end gap-0.5">
                                @if($movement->quantity_kg)
                                    <span class="text-sm font-semibold font-data text-slate-700 {{ $movement->is_annuled ? 'line-through' : '' }}">
                                        {{ number_format($movement->quantity_kg, 2) }}
                                        <span class="text-xs font-normal text-slate-400">kg</span>
                                    </span>
                                @endif
                                <span class="text-xs font-data text-slate-500 {{ $movement->is_annuled ? 'line-through' : '' }}">
                                    {{ $movement->quantity_bultos }}
                                    <span class="text-slate-400">blt</span>
                                </span>
                            </div>
                        </td>

                        {{-- Origen / Destino --}}
                        <td class="px-5 py-3.5">
                            <span class="text-sm text-slate-600 {{ $movement->is_annuled ? 'line-through' : '' }}">
                                {{ $movement->destination_or_source }}
                            </span>
                        </td>

                        {{-- Notas --}}
                        <td class="px-5 py-3.5 max-w-[200px]">
                            @if($movement->notes)
                                <span class="text-xs text-slate-500 truncate block" title="{{ $movement->notes }}">
                                    {{ $movement->notes }}
                                </span>
                            @else
                                <span class="text-xs text-slate-300">—</span>
                            @endif
                        </td>

                        {{-- Acciones --}}
                        <td class="px-5 py-3.5 text-center whitespace-nowrap">
                            @if($movement->is_annuled || str_contains($movement->destination_or_source, 'Anulación de Movimiento'))
                                <span class="text-xs text-slate-300 italic">Sin acciones</span>
                            @else
                                <form action="{{ route('inventory.movements.annul', $movement->id) }}" method="POST"
                                    onsubmit="return confirm('¿Confirmas la anulación contable de esta operación? Se creará un contra-asentamiento automático.');">
                                    @csrf
                                    <button type="submit"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-amber-700 bg-amber-50 border border-amber-200 rounded-lg hover:bg-amber-100 hover:border-amber-300 transition-all">
                                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                                        </svg>
                                        Anular
                                    </button>
                                </form>
                            @endif
                        </td>

                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-6 py-16 text-center">
                            <div class="flex flex-col items-center gap-3">
                                <div class="w-12 h-12 rounded-2xl bg-slate-100 flex items-center justify-center">
                                    <svg class="w-6 h-6 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 16V4m0 0L3 8m4-4l4 4m6 0v12m0 0l4-4m-4 4l-4-4" />
                                    </svg>
                                </div>
                                <div>
                                    <p class="text-sm font-medium text-slate-500">Sin movimientos registrados</p>
                                    <p class="text-xs text-slate-400 mt-0.5">Los movimientos de inventario aparecerán aquí.</p>
                                </div>
                                <a href="{{ route('inventory.movements.create') }}"
                                   class="mt-1 inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold text-indigo-600 bg-indigo-50 border border-indigo-200 rounded-lg hover:bg-indigo-100 transition-all">
                                    Registrar primer movimiento
                                </a>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Paginación (compatible con paginate() y get()) --}}
    <div class="px-5 py-3 border-t border-slate-100 bg-slate-50/50 flex items-center justify-between">
        <p class="text-xs text-slate-400 font-data">
            {{ $movements->count() }} registro{{ $movements->count() !== 1 ? 's' : '' }}
        </p>
        @if(method_exists($movements, 'hasPages') && $movements->hasPages())
            <div>{{ $movements->links() }}</div>
        @endif
    </div>
</div>

@endsection