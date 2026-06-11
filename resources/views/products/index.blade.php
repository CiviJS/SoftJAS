@extends('layouts.app')

@section('title', 'Catálogo de Productos')
@section('header', 'Bodega de Producto Terminado')

@section('content')

{{-- ─── ENCABEZADO Y ACCIONES INTERACTIVAS ────────────────────────────── --}}
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-8">
    <div>
        <h2 class="text-xl font-semibold text-slate-800">Inventario Consolidado</h2>
        <p class="text-sm text-slate-500 mt-0.5">Listado de referencias producidas y bultos disponibles en bodega.</p>
    </div>
    <div>
        <a href="{{ route('products.create') }}" 
           class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-semibold text-white bg-indigo-600 rounded-xl hover:bg-indigo-700 active:scale-95 transition-all shadow-md shadow-indigo-500/20">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
            </svg>
            Nueva Referencia
        </a>
    </div>
</div>

{{-- ─── CONTENEDOR PRINCIPAL / TABLA DE STOCK ────────────────────────── --}}
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse bg-white">
            <thead class="bg-slate-50/70 border-b border-slate-100 text-xs font-semibold text-slate-500 uppercase tracking-wider">
                <tr>
                    <th class="px-6 py-4 w-20">ID</th>
                    <th class="px-6 py-4">Nombre del Producto</th>
                    <th class="px-6 py-4">Especificación Técnica</th>
                    <th class="px-6 py-4 text-right">Stock Actual</th>
                    <th class="px-6 py-4">Notas / Observaciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-sm">
                @forelse($products as $product)
                    <tr class="hover:bg-slate-50/60 transition-colors group">
                        {{-- ID con fuente de datos --}}
                        <td class="px-6 py-4 whitespace-nowrap font-data text-slate-400 text-xs">
                            #{{ str_pad($product->id, 4, '0', STR_PAD_LEFT) }}
                        </td>
                        
                        {{-- Nombre Principal --}}
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="font-semibold text-slate-800 group-hover:text-indigo-600 transition-colors">
                                {{ $product->name }}
                            </span>
                        </td>
                        
                        {{-- Badge de Especificación --}}
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-medium bg-slate-100 text-slate-700 border border-slate-200/60 tracking-wide">
                                {{ $product->specification }}
                            </span>
                        </td>
                        
                        {{-- Control Semáforo de Stock --}}
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            @if($product->stock_bultos <= 5)
                                <span class="inline-flex items-center justify-end font-data font-bold text-rose-600 bg-rose-50 px-2.5 py-1 rounded-lg border border-rose-100 animate-pulse-subtle" title="Stock crítico en planta">
                                    {{ $product->stock_bultos }} blt
                                </span>
                            @else
                                <span class="inline-flex items-center justify-end font-data font-semibold text-emerald-600 bg-emerald-50 px-2.5 py-1 rounded-lg border border-emerald-100">
                                    {{ $product->stock_bultos }} blt
                                </span>
                            @endif
                        </td>
                        
                        {{-- Notas con truncado limpio --}}
                        <td class="px-6 py-4 text-slate-500 max-w-xs truncate text-xs leading-relaxed">
                            {{ $product->notes ?? '—' }}
                        </td>
                    </tr>
                @empty
                    {{-- ESTADO VACÍO TOTALMENTE DISEÑADO --}}
                    <tr>
                        <td colspan="5" class="px-6 py-16 text-center">
                            <div class="flex flex-col items-center justify-center max-w-xs mx-auto">
                                <div class="w-12 h-12 rounded-xl bg-slate-100 flex items-center justify-center mb-4">
                                    <svg class="w-6 h-6 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                                    </svg>
                                </div>
                                <h4 class="text-sm font-semibold text-slate-700">Catálogo vacío</h4>
                                <p class="text-xs text-slate-400 mt-1 leading-normal">No hay referencias de producto terminado configuradas en el sistema actualmente.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection