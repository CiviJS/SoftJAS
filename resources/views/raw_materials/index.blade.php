@extends('layouts.app')

@section('title', 'SoftJAS - Inventario de Materia Prima')
@section('header', 'Control de Materia Prima')

@section('content')

{{-- ─── ENCABEZADO ──────────────────── --}}
{{-- ─── ENCABEZADO ──────────────────── --}}
<div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
    <div>
        <h2 class="text-2xl font-bold text-slate-800">Existencias en Bodega</h2>
        <p class="text-slate-500">Gestión de resinas, pigmentos y aditivos.</p>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('type-materials.index') }}" class="px-4 py-2 text-sm font-medium text-slate-600 bg-white border border-slate-200 rounded-lg hover:bg-slate-50 transition shadow-sm">Configurar Tipos</a>
        <a href="{{ route('raw-materials.create') }}" class="px-4 py-2 text-sm font-medium text-slate-600 bg-white border border-slate-200 rounded-lg hover:bg-slate-50 transition shadow-sm">Nuevo Material</a>
        <a href="{{ route('raw-materials.create-entry') }}" class="px-4 py-2 text-sm font-semibold text-white bg-indigo-600 rounded-lg hover:bg-indigo-700 shadow-lg shadow-indigo-200 transition">Registrar Ingreso</a>
    </div>
</div>

{{-- Ajuste de alineación en el contenedor principal --}}
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead class="bg-slate-50 border-b border-slate-100">
                <tr class="text-xs font-semibold text-slate-500 uppercase tracking-wider">
                    <th class="px-6 py-4">Material</th>
                    <th class="px-6 py-4">Proveedor</th>
                    <th class="px-6 py-4 text-right">Existencia</th>
                    <th class="px-6 py-4 text-center">Estado</th>
                    <th class="px-6 py-4 text-center">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-sm">
                @forelse($materials as $material)
                <tr class="hover:bg-slate-50 transition-colors">
                    {{-- Nombre --}}
                    <td class="px-6 py-4">
                        <div class="font-semibold text-slate-800">{{ $material->name }}</div>
                    </td>
                    
                    {{-- Marca --}}
                    <td class="px-6 py-4 text-slate-500">
                        {{ $material->brand ?? 'N/A' }}
                    </td>

                    {{-- Existencia (Alineado a la derecha) --}}
                    <td class="px-6 py-4 text-right font-bold text-emerald-700">
                        {{ number_format($material->stock_total, 2) }}
                        <span class="text-[10px] text-slate-400 font-normal ml-1">{{ $material->unit_type }}</span>
                    </td>
                    
                    {{-- Estado (Centrado perfecto) --}}
                    <td class="px-6 py-4 text-center">
                        <div class="flex justify-center">
                            @if($material->unidades <= $material->min_alert_unidades)
                                <span class="px-3 py-1 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-100">
                                    CRÍTICO
                                </span>
                            @else
                                <span class="px-3 py-1 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-100">
                                    ESTABLE
                                </span>
                            @endif
                        </div>
                    </td>
                    
                    {{-- Acciones (Centrado perfecto) --}}
                    <td class="px-6 py-4 text-center">
                        <div class="flex justify-center">
                            <a href="{{ route('raw-materials.edit', $material->id) }}" 
                               class="px-4 py-1.5 text-xs font-semibold text-indigo-600 bg-indigo-50 rounded-lg hover:bg-indigo-100 transition-all">
                                Editar
                            </a>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="px-6 py-12 text-center text-slate-400">
                        No hay materiales registrados.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection