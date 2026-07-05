@extends('layouts.app')

@section('title', 'SoftJAS - Inventario de Materia Prima')
@section('header', 'Control de Materia Prima')

@section('content')

    {{-- ─── Encabezado y Acciones ──────────────────── --}}
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-8">
        <div>
            <h2 class="text-xl font-semibold text-slate-800">Existencias en Bodega</h2>
            <p class="text-sm text-slate-500 mt-0.5">Resinas, Pigmentos, Lubricantes y Aditivos registrados en la planta.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('type-materials.index') }}"
                class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-medium text-slate-600 bg-white border border-slate-200 rounded-xl hover:bg-slate-50 hover:border-slate-300 transition-all shadow-sm">
                Configurar Tipos
            </a>
            <a href="{{ route('raw-materials.create') }}"
                class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-medium text-slate-600 bg-white border border-slate-200 rounded-xl hover:bg-slate-50 hover:border-slate-300 transition-all shadow-sm">
                Nuevo Material
            </a>
            <a href="{{ route('raw-materials.create-entry') }}"
                class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-semibold text-white bg-indigo-600 rounded-xl hover:bg-indigo-700 transition-all shadow-md shadow-indigo-500/20">
                Registrar Ingreso MP
            </a>
        </div>
    </div>

    {{-- ─── Contenedor de Tarjetas ──────────────────── --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        @forelse($materials as $material)
            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm hover:border-indigo-200 transition-all">

                {{-- Header: Marca y Estado --}}
                <div class="flex justify-between items-start mb-4">
                    <span
                        class="px-2 py-1 bg-slate-100 text-[10px] font-bold uppercase tracking-wider text-slate-600 rounded-md">
                        {{ $material->brand ?? 'Genérico' }}
                    </span>
                    @if($material->unidades <= $material->min_alert_unidades)
                        <span
                            class="px-2 py-1 bg-rose-50 text-rose-700 text-[10px] font-bold uppercase tracking-wider rounded-md border border-rose-100">Crítico</span>
                    @else
                        <span
                            class="px-2 py-1 bg-emerald-50 text-emerald-700 text-[10px] font-bold uppercase tracking-wider rounded-md border border-emerald-100">Estable</span>
                    @endif
                </div>

                {{-- Nombre --}}
                <h3 class="text-base font-bold text-slate-800 mb-4">{{ $material->name }}</h3>

                {{-- Detalles técnicos en Grid --}}
                <div class="grid grid-cols-2 gap-2 mb-4">
                    <div class="bg-slate-50 p-2 rounded-lg">
                        <p class="text-[9px] uppercase text-slate-400 font-bold">Existencia</p>
                        <p class="text-sm font-bold text-slate-700 font-mono">{{ $material->unidades }} <span
                                class="text-[10px] font-normal text-slate-400">uds</span></p>
                    </div>
                    <div class="bg-slate-50 p-2 rounded-lg">
                        <p class="text-[9px] uppercase text-slate-400 font-bold">Total Neto</p>
                        <p class="text-sm font-bold text-emerald-700 font-mono">{{ number_format($material->stock_total, 2) }}
                            <span class="text-[10px] font-normal text-emerald-500">{{ $material->unit_type }}</span></p>
                    </div>
                </div>

                {{-- Pie de tarjeta --}}
                <div class="pt-3 border-t border-slate-100 flex justify-between items-center">
                    <span class="text-[11px] text-slate-400 truncate">{{ $material->volumen_unitario }}
                        {{ $material->unit_type }}/ud</span>
                    <form action="{{ route('raw-materials.delete', $material->id) }}" method="POST"
                        onsubmit="return confirm('¿Está seguro de eliminar este material? Esta acción no se puede deshacer.');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-xs font-semibold text-rose-600 hover:text-rose-700 transition-all">
                            Eliminar material
                        </button>
                    </form>

                    <a href="{{ route('raw-materials.edit', $material->id) }}"
                        class="px-4 py-1.5 text-xs font-semibold text-indigo-600 bg-indigo-50 rounded-lg hover:bg-indigo-100 transition-all">
                        Modificar
                    </a>
                </div>
            </div>
        @empty
            <div class="col-span-full py-16 text-center text-slate-400 border border-dashed border-slate-200 rounded-2xl">
                <p class="text-sm font-semibold text-slate-700">Sin Materias Primas</p>
                <p class="text-xs mt-1">No hay insumos cargados en el inventario actual de la planta.</p>
            </div>
        @endforelse
    </div>

@endsection