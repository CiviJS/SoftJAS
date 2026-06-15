@extends('layouts.app')

@section('title', 'SoftJAS - Inventario de Materia Prima')
@section('header', 'Control de Materia Prima')

@section('content')

{{-- ─── ENCABEZADO Y BOTONES DE ACCIÓN CONFIGURADOS ──────────────────── --}}
<div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-8">
    <div>
        <h2 class="text-xl font-semibold text-slate-800">Existencias en Bodega</h2>
        <p class="text-sm text-slate-500 mt-0.5">Resinas, Pigmentos, Lubricantes y Aditivos registrados en la planta.</p>
    </div>
    <div class="flex flex-wrap items-center gap-2.5">
        {{-- NUEVO: Botón Secundario (Configuración de Tipos de Materiales) --}}
        <a href="{{ route('type-materials.index') }}" 
           class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-medium text-slate-600 bg-white border border-slate-200 rounded-xl hover:bg-slate-50 hover:border-slate-300 hover:text-slate-800 transition-all shadow-sm">
            <svg class="w-4 h-4 text-slate-400 group-hover:text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
            </svg>
            Configurar Tipos
        </a>

        {{-- Botón Secundario (Catálogo) --}}
        <a href="{{ route('raw-materials.create') }}" 
           class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-medium text-slate-600 bg-white border border-slate-200 rounded-xl hover:bg-slate-50 hover:border-slate-300 transition-all shadow-sm">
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
                    <th class="px-6 py-4">Presentación / Empaque</th>
                    <th class="px-6 py-4 text-right">Existencia Física</th>
                    <th class="px-6 py-4 text-right">Contenido Neto Total</th>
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

                        {{-- Presentación Unitaria --}}
                        <td class="px-6 py-4 whitespace-nowrap text-slate-500">
                            {{ $material->volumen_unitario }} <span class="text-xs text-slate-400">{{ $material->unit_type }} / ud</span>
                        </td>
                        
                        {{-- Unidades Físicas (Conteo de empaques/latas/bultos) --}}
                        <td class="px-6 py-4 whitespace-nowrap text-right font-data text-slate-700 font-medium">
                            {{ $material->unidades }} <span class="text-xs text-slate-400 font-normal">uds</span>
                        </td>

                        {{-- Stock Total Calculado (Contenido Neto en Bodega) --}}
                        <td class="px-6 py-4 whitespace-nowrap text-right font-data text-emerald-700 font-bold">
                            {{ number_format($material->stock_total, 2) }} <span class="text-xs text-emerald-500 font-normal">{{ $material->unit_type }}</span>
                        </td>
                        
                        {{-- Badges de Estado Dinámicos basados en Unidades disponibles --}}
                        <td class="px-6 py-4 whitespace-nowrap text-center">
                            @if($material->unidades <= $material->min_alert_unidades)
                                <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-100 tracking-wide">
                                    Stock Crítico (≤ {{ $material->min_alert_unidades }} uds)
                                </span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-100/80 tracking-wide">
                                    Estable
                                </span>
                            @endif
                        </td>
                        
                        {{-- Botón Modificar --}}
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
                        <td colspan="7" class="px-6 py-16 text-center">
                            <div class="flex flex-col items-center justify-center max-w-xs mx-auto">
                                <div class="w-12 h-12 rounded-xl bg-slate-100 flex items-center justify-center mb-4">
                                    <svg class="w-6 h-6 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                                    </svg>
                                </div>
                                <h4 class="text-sm font-semibold text-slate-700">Sin Materias Primas</h4>
                                <p class="text-xs text-slate-400 mt-1 leading-normal">No hay resinas, aditivos, pigmentos o consumibles cargados en el inventario actual de la planta.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection