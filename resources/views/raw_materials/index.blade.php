@extends('layouts.app')

@section('title', 'SoftJAS - Inventario de Materia Prima')
@section('header', 'Control de Materia Prima')

@section('content')

{{-- ─── ENCABEZADO Y BOTONES DE ACCIÓN CONFIGURADOS ──────────────────── --}}
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-8">
    <div>
        <h2 class="text-xl font-semibold text-slate-800">Existencias en Bodega</h2>
        <p class="text-sm text-slate-500 mt-0.5">Resinas, Pigmentos y Aditivos disponibles para mezcla y extrusión.</p>
    </div>
    <div class="flex items-center gap-2.5">
        {{-- Botón Secundario (Catálogo) --}}
        <a href="{{ route('raw-materials.create') }}" 
           class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-medium text-slate-600 bg-white border border-slate-200 rounded-xl hover:bg-slate-50 hover:border-slate-300 transition-all">
            <svg class="w-4 h-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 13h6m-3-3v6m5 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
            </svg>
            Nuevo Material
        </a>
        
        {{-- Botón Primario (Ingreso) --}}
        <a href="{{ route('raw-materials.create-entry') }}" 
           class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-semibold text-white bg-indigo-600 rounded-xl hover:bg-indigo-700 active:scale-95 transition-all shadow-md shadow-indigo-500/20">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
            </svg>
            Registrar Ingreso MP
        </a>
    </div>
</div>

{{-- ─── CONTENEDOR PRINCIPAL / TABLA DE CONTROL DE MATERIALES ────────── --}}
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse bg-white">
            <thead class="bg-slate-50/70 border-b border-slate-100 text-xs font-semibold text-slate-500 uppercase tracking-wider">
                <tr>
                    <th class="px-6 py-4">Material</th>
                    <th class="px-6 py-4">Marca / Proveedor</th>
                    <th class="px-6 py-4 text-right">Stock (Kg)</th>
                    <th class="px-6 py-4 text-right">Stock (Bultos)</th>
                    <th class="px-6 py-4 text-center">Estado / Alerta</th>
                    <th class="px-6 py-4 text-center w-28">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-sm">
                @forelse($materials as $material)
                    <tr class="hover:bg-slate-50/60 transition-colors group">
                        {{-- Nombre del Material --}}
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="font-semibold text-slate-800 group-hover:text-indigo-600 transition-colors">
                                {{ $material->name }}
                            </span>
                        </td>
                        
                        {{-- Marca o Genérico --}}
                        <td class="px-6 py-4 whitespace-nowrap text-slate-500 font-medium">
                            {{ $material->brand ?? 'Sin marca / genérico' }}
                        </td>
                        
                        {{-- Stock Kg (font-data) --}}
                        <td class="px-6 py-4 whitespace-nowrap text-right font-data text-slate-700 font-medium">
                            {{ number_format($material->stock_kg, 2) }} <span class="text-xs text-slate-400 font-normal">kg</span>
                        </td>
                        
                        {{-- Stock Bultos (font-data) --}}
                        <td class="px-6 py-4 whitespace-nowrap text-right font-data text-slate-700 font-medium">
                            {{ $material->stock_bultos }} <span class="text-xs text-slate-400 font-normal">blt</span>
                        </td>
                        
                        {{-- Badges de Estado Dinámicos --}}
                        <td class="px-6 py-4 whitespace-nowrap text-center">
                            @if($material->stock_bultos <= $material->min_alert_bultos)
                                <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-100 tracking-wide animate-pulse-subtle">
                                    Stock Crítico (≤ {{ $material->min_alert_bultos }})
                                </span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-100/80 tracking-wide">
                                    Estable
                                </span>
                            @endif
                        </td>
                        
                        {{-- Botón Modificar Estilizado --}}
                        <td class="px-6 py-4 whitespace-nowrap text-center">
                            <a href="{{ route('raw-materials.edit', $material->id) }}" 
                               class="inline-flex items-center justify-center px-3 py-1 text-xs font-semibold text-indigo-600 bg-indigo-50 border border-indigo-100/50 rounded-md hover:bg-indigo-100 hover:text-indigo-700 transition-all">
                                Modificar
                            </a>
                        </td>
                    </tr>
                @empty
                    {{-- ESTADO VACÍO TOTALMENTE DISEÑADO --}}
                    <tr>
                        <td colspan="6" class="px-6 py-16 text-center">
                            <div class="flex flex-col items-center justify-center max-w-xs mx-auto">
                                <div class="w-12 h-12 rounded-xl bg-slate-100 flex items-center justify-center mb-4">
                                    <svg class="w-6 h-6 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                                    </svg>
                                </div>
                                <h4 class="text-sm font-semibold text-slate-700">Sin Materias Primas</h4>
                                <p class="text-xs text-slate-400 mt-1 leading-normal">No hay resinas, aditivos o pigmentos cargados en el inventario actual de la planta.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection