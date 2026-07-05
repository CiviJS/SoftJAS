@extends('layouts.app')

@section('title', 'Historial de Mantenimientos')
@section('header', 'Hojas de Vida - Maquinaria')

@section('content')

{{-- ─── Encabezado ─────────────────────────────────────────────────── --}}
<div class="flex items-start justify-between mb-6">
    <div>
        <h2 class="text-xl font-semibold text-slate-800">Bitácora de Soporte Técnico</h2>
        <p class="text-sm text-slate-500 mt-0.5">Historial completo de reparaciones, calibraciones y mantenimientos</p>
    </div>
    <a href="{{ route('maintenances.create') }}"
       class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-semibold text-white bg-indigo-600 rounded-xl hover:bg-indigo-700 transition-all shadow-md shadow-indigo-500/20">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M11 4a2 2 0 114 0v1a1 1 0 001 1h3a1 1 0 011 1v3a1 1 0 01-1 1h-1a2 2 0 100 4h1a1 1 0 011 1v3a1 1 0 01-1 1h-3a1 1 0 01-1-1v-1a2 2 0 10-4 0v1a1 1 0 01-1 1H7a1 1 0 01-1-1v-3a1 1 0 00-1-1H4a2 2 0 110-4h1a1 1 0 001-1V7a1 1 0 011-1h3a1 1 0 001-1V4z" />
        </svg>
        Registrar Intervención
    </a>
</div>

{{-- ─── Contenedor de Tarjetas ──────────────────────────────────────── --}}
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
    @forelse($maintenances as $item)
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm hover:border-indigo-200 transition-all flex flex-col">
            
            {{-- Header --}}
            <div class="flex justify-between items-start mb-4">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[10px] font-bold uppercase tracking-wide 
                    {{ $item->type === 'Preventivo' ? 'bg-blue-50 text-blue-700 border border-blue-200' : 'bg-rose-50 text-rose-700 border border-rose-200' }}">
                    {{ $item->type }}
                </span>
                <span class="text-[11px] font-mono font-medium text-slate-400">
                    {{ \Carbon\Carbon::parse($item->maintenance_date)->format('Y-m-d') }}
                </span>
            </div>

            {{-- Info --}}
            <div class="mb-3">
                <h3 class="text-base font-bold text-slate-800 uppercase tracking-tight">{{ $item->machine->name }}</h3>
            </div>

            <div class="flex-grow mb-4">
                <p class="text-xs text-slate-600 leading-relaxed line-clamp-3">
                    {{ $item->description }}
                </p>
            </div>

            {{-- Footer: Responsable y Acción --}}
            <div class="pt-4 border-t border-slate-100 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <div class="w-6 h-6 rounded-full bg-slate-100 flex items-center justify-center text-[10px] font-bold text-slate-500">
                        {{ substr($item->responsible, 0, 1) }}
                    </div>
                    <span class="text-xs font-semibold text-slate-600">{{ $item->responsible ?? 'N/A' }}</span>
                </div>

            
            </div>
        </div>
    @empty
        <div class="col-span-full py-16 text-center bg-white rounded-2xl border border-slate-200 border-dashed">
            <p class="text-sm text-slate-500">Sin mantenimientos registrados.</p>
        </div>
    @endforelse
</div>

{{-- ─── Paginación ─────────────────────────────────────────────────── --}}
@if(method_exists($maintenances, 'hasPages') && $maintenances->hasPages())
    <div class="mt-8">
        {{ $maintenances->links() }}
    </div>
@endif

@endsection