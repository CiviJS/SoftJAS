@extends('layouts.app')

@section('title', 'Añadir Nueva Materia Prima')
@section('header', 'Catálogo de Materia Prima')

@section('content')

{{-- ─── ENCABEZADO Y ACCIÓN DE RETORNO ───────────────────────────────── --}}
<div class="flex items-center justify-between mb-8 max-w-2xl mx-auto">
    <div>
        <h2 class="text-xl font-semibold text-slate-800">Registrar Nuevo Insumo / Pintura</h2>
        <p class="text-sm text-slate-500 mt-0.5">Añade una nueva referencia al catálogo para poder controlar su inventario posterior.</p>
    </div>
    <a href="{{ route('raw-materials.index') }}"
       class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium text-slate-600 bg-white border border-slate-200 rounded-lg hover:bg-slate-50 hover:border-slate-300 transition-all">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
        </svg>
        Volver
    </a>
</div>

{{-- ─── CONTENEDOR DEL FORMULARIO DE REGISTRO ────────────────────────── --}}
<div class="max-w-2xl mx-auto">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        
        {{-- Subcabecera Estilizada --}}
        <div class="flex items-center gap-3 px-6 py-4 border-b border-slate-100 bg-slate-50/70">
            <div class="w-6 h-6 rounded-md bg-indigo-100 flex items-center justify-center">
                <svg class="w-3.5 h-3.5 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 13h6m-3-3v6m5 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
            </div>
            <h3 class="text-sm font-semibold text-slate-700">Ficha Técnica del Insumo</h3>
        </div>

        {{-- Formulario de Registro --}}
        <form action="{{ route('raw-materials.store') }}" method="POST" class="p-6 space-y-5">
            @csrf

            {{-- Nombre del Material --}}
            <div>
                <label for="name" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                    Nombre del Material <span class="text-red-400 normal-case font-normal">*</span>
                </label>
                <input type="text" name="name" id="name" required value="{{ old('name') }}"
                       placeholder="Ej. Pintura Nitrocelulosa Azul Rey, Resina PP..." 
                       class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 font-medium placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 transition-all @error('name') border-red-300 bg-red-50/50 @enderror">
                @error('name')<p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>@enderror
            </div>

            {{-- Marca / Proveedor --}}
            <div>
                <label for="brand" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                    Marca / Proveedor <span class="normal-case font-normal text-slate-400 ml-1">Opcional</span>
                </label>
                <input type="text" name="brand" id="brand" value="{{ old('brand') }}"
                       placeholder="Ej. Pintuco, Esenttia, Genérico" 
                       class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 font-medium placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 transition-all @error('brand') border-red-300 bg-red-50/50 @enderror">
                @error('brand')<p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>@enderror
            </div>

            {{-- Alerta de Stock Mínimo --}}
            <div>
                <label for="min_alert_bultos" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                    Alerta de Stock Mínimo <span class="text-red-400 normal-case font-normal">*</span>
                </label>
                <div class="relative rounded-lg shadow-sm">
                    <input type="number" name="min_alert_bultos" id="min_alert_bultos" required min="0" 
                           value="{{ old('min_alert_bultos', 5) }}"
                           class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 font-data placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 transition-all @error('min_alert_bultos') border-red-300 bg-red-50/50 @enderror">
                    <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none">
                        <span class="text-xs font-medium text-slate-400">blt</span>
                    </div>
                </div>
                <p class="text-xs text-slate-400 mt-1.5">El sistema activará la alerta visual cuando el stock en bodega sea igual o menor a este número.</p>
                @error('min_alert_bultos')<p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>@enderror
            </div>

            {{-- Acciones del Formulario --}}
            <div class="pt-4 border-t border-slate-100 flex items-center justify-between">
                <a href="{{ route('raw-materials.index') }}" 
                   class="text-sm font-medium text-slate-500 hover:text-slate-700 transition-colors">
                    Cancelar
                </a>
                <button type="submit" 
                        class="inline-flex items-center gap-2 px-6 py-2.5 text-sm font-semibold text-white bg-indigo-600 rounded-xl hover:bg-indigo-700 active:scale-95 transition-all shadow-md shadow-indigo-500/20 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                    Guardar en Catálogo
                </button>
            </div>
        </form>
    </div>
</div>

@endsection