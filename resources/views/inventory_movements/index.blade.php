@extends('layouts.app')

@section('title', 'Historial de Movimientos')
@section('header', 'Auditoría de Inventario')

@section('content')

    <div class="flex items-start justify-between mb-6">
        <div>
            <h2 class="text-xl font-semibold text-slate-800">Kardex de Movimientos</h2>
            <p class="text-sm text-slate-500 mt-0.5">Registro en tiempo real</p>
        </div>
        <a href="{{ route('inventory.movements.create') }}"
            class="px-4 py-2 bg-indigo-600 text-white text-sm font-semibold rounded-xl hover:bg-indigo-700 transition-all">
            + Registrar
        </a>
    </div>

    {{-- Contenedor de Tarjetas --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        @forelse($movements as $movement)
            <div
                class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm hover:border-indigo-200 transition-all {{ $movement->is_annuled ? 'opacity-60 bg-slate-50' : '' }}">

                {{-- Header de la tarjeta --}}
                <div class="flex justify-between items-start mb-4">
                    <span
                        class="px-2 py-1 bg-slate-100 text-[10px] font-bold uppercase tracking-wider text-slate-600 rounded-md">
                        {{ str_replace('_', ' ', $movement->type) }}
                    </span>
                    <span class="text-[11px] font-mono text-slate-400">
                        {{ \Carbon\Carbon::parse($movement->movement_date)->format('d/m/Y') }}
                    </span>
                </div>

                {{-- Cuerpo de la tarjeta --}}
                <div class="space-y-1 mb-4">
                    <h3 class="text-base font-bold text-slate-800 leading-tight">
                        {{ $movement->movable->name ?? 'N/A' }}
                    </h3>
                    <p class="text-xs font-medium text-slate-400 uppercase tracking-wide">
                        {{ $movement->movable->brand ?? 'Sin marca' }}
                    </p>
                </div>

                {{-- Detalles técnicos --}}
                <div class="grid grid-cols-2 gap-2 mb-4">
                    <div class="bg-slate-50 p-2 rounded-lg">
                        <p class="text-[9px] uppercase text-slate-400 font-bold">Cantidad</p>
                        <p class="text-sm font-bold text-slate-800 font-mono">
                            {{ number_format($movement->cantidad, 2) }}
                            <span
                                class="text-[10px] font-normal text-slate-500">{{ $movement->movable->unit_type ?? 'unid' }}</span>
                        </p>
                    </div>
                    <div class="bg-slate-50 p-2 rounded-lg">
                        <p class="text-[9px] uppercase text-slate-400 font-bold">Destino/Origen</p>
                        <p class="text-xs font-semibold text-slate-700 truncate">{{ $movement->destination_or_source }}</p>
                    </div>
                </div>

                {{-- Pie de tarjeta --}}
                <div class="pt-3 border-t border-slate-100 flex justify-between items-center">
                    <p class="text-[11px] text-slate-500 italic truncate max-w-[150px]">
                        {{ $movement->notes ?: 'Sin notas' }}
                    </p>
 
                    @if(!$movement->is_annuled)
                    <div class="flex justify-center">
                                <form action="{{ route('inventory.movements.annul', $movement->id) }}" method="POST" onsubmit="return confirm('¿Anular movimiento?');">
                                    @csrf
                                    <button type="submit" class="px-4 py-1.5 text-xs font-semibold text-red-600 bg-red-50 rounded-lg hover:bg-red-100 transition-all">
                                        Anular
                                    </button>
                                </form>
                            </div>
                    @else
                        <span class="text-[10px] text-slate-300 font-bold uppercase">Anulado</span>
                    @endif
                </div>
            </div>
        @empty
            <div class="col-span-full py-12 text-center text-slate-400 text-sm">
                No hay movimientos registrados actualmente.
            </div>
        @endforelse
    </div>

    {{-- Paginación --}}
    <div class="mt-8">
        {{ $movements->links() }}
    </div>

@endsection