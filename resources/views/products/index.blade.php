@extends('layouts.app')

@section('title', 'Catálogo de Productos')
@section('header', 'Bodega de Producto Terminado')

@section('content')

{{-- ─── Encabezado ──────────────────── --}}
<div class="flex items-start justify-between mb-6">
    <div>
        <h2 class="text-xl font-semibold text-slate-800">Inventario Consolidado</h2>
        <p class="text-sm text-slate-500 mt-0.5">Listado de referencias producidas y bultos disponibles en bodega.</p>
    </div>
    <a href="{{ route('products.create') }}" class="px-4 py-2 bg-indigo-600 text-white text-sm font-semibold rounded-xl hover:bg-indigo-700 transition-all flex items-center gap-2">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>
        Nueva Referencia
    </a>
</div>

{{-- ─── Contenedor de Tarjetas ──────────────────── --}}
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
    @forelse($products as $product)
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm hover:border-indigo-200 transition-all">
            
            {{-- Header: ID y Especificación --}}
            <div class="flex justify-between items-start mb-4">
                <span class="text-[10px] font-mono font-bold text-slate-400">
                    #{{ str_pad($product->id, 4, '0', STR_PAD_LEFT) }}
                </span>
                <span class="px-2 py-1 bg-slate-100 text-[10px] font-bold uppercase tracking-wider text-slate-600 rounded-md border border-slate-200/60">
                    {{ $product->specification }}
                </span>
            </div>

            {{-- Nombre --}}
            <div class="mb-4">
                <h3 class="text-base font-bold text-slate-800 leading-tight">
                    {{ $product->name }}
                </h3>
            </div>

            {{-- Stock con Semáforo --}}
            <div class="mb-4">
                <p class="text-[9px] uppercase text-slate-400 font-bold mb-1">Stock Actual</p>
                @if($product->stock_bultos <= 5)
                    <span class="inline-block px-3 py-1 font-mono font-bold text-rose-600 bg-rose-50 rounded-lg border border-rose-100">
                        {{ $product->stock_bultos }} bultos
                    </span>
                @else
                    <span class="inline-block px-3 py-1 font-mono font-semibold text-emerald-600 bg-emerald-50 rounded-lg border border-emerald-100">
                        {{ $product->stock_bultos }} bultos
                    </span>
                @endif
            </div>

            {{-- Notas --}}
            <div class="pt-3 border-t border-slate-100">
                <p class="text-[11px] text-slate-500 italic truncate">
                    {{ $product->notes ?: 'Sin observaciones' }}
                </p>
            </div>
        </div>
    @empty
        <div class="col-span-full py-16 text-center text-slate-400 border border-dashed border-slate-200 rounded-2xl">
            <p class="text-sm font-semibold text-slate-700">Catálogo vacío</p>
            <p class="text-xs mt-1">No hay referencias de producto terminado configuradas.</p>
        </div>
    @endforelse
</div>

@endsection