@extends('layouts.app')

@section('title', 'Registrar Producto')
@section('header', 'Catálogo de Productos')

@section('content')

{{-- ─── ENCABEZADO DE LA VISTA ────────────────────────────────────────── --}}
<div class="flex items-center justify-between mb-8">
    <div>
        <h2 class="text-xl font-semibold text-slate-800">Registrar Nueva Referencia</h2>
        <p class="text-sm text-slate-500 mt-0.5">Crea el producto en el catálogo para permitir registros de producción y despacho.</p>
    </div>
    <a href="{{ route('products.index') }}"
       class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium text-slate-600 bg-white border border-slate-200 rounded-lg hover:bg-slate-50 hover:border-slate-300 transition-all">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
        </svg>
        Volver
    </a>
</div>

<form action="{{ route('products.store') }}" method="POST" class="space-y-5 max-w-2xl mx-auto">
    @csrf

    {{-- ─── BLOQUE ÚNICO: DATOS DE LA REFERENCIA ──────────────────────── --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        
        <div class="flex items-center gap-3 px-6 py-4 border-b border-slate-100 bg-slate-50/70">
            <div class="w-6 h-6 rounded-md bg-indigo-100 flex items-center justify-center">
                <svg class="w-3.5 h-3.5 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                </svg>
            </div>
            <h3 class="text-sm font-semibold text-slate-700">Especificaciones del Producto</h3>
        </div>

        <div class="p-6 space-y-5">
            {{-- Nombre Comercial / Cliente --}}
            <div>
                <label for="name" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                    Nombre Comercial / Cliente <span class="text-red-400 normal-case font-normal">*</span>
                </label>
                <input type="text" name="name" id="name" required value="{{ old('name') }}"
                       placeholder="Ej: Bolsa Bananera Azul Con Perforación"
                       class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 font-medium placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 transition-all @error('name') border-red-300 bg-red-50/50 @enderror">
                @error('name')<p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>@enderror
            </div>

            {{-- Especificación Técnica --}}
            <div>
                <label for="specification" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                    Especificación Técnica (Medidas / Calibre) <span class="text-red-400 normal-case font-normal">*</span>
                </label>
                <input type="text" name="specification" id="specification" required value="{{ old('specification') }}"
                       placeholder="Ej: 90cm x 120cm - Cb 1.2"
                       class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 font-data placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 transition-all @error('specification') border-red-300 bg-red-50/50 @enderror">
                @error('specification')<p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>@enderror
            </div>

            {{-- Notas u Observaciones --}}
            <div>
                <label for="notes" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                    Notas u Observaciones <span class="normal-case font-normal text-slate-400 ml-1">Opcional</span>
                </label>
                <textarea name="notes" id="notes" rows="4" 
                          placeholder="Detalles particulares del empaque, requerimientos especiales del cliente..."
                          class="w-full px-3.5 py-3 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 transition-all resize-none leading-relaxed @error('notes') border-red-300 @enderror">{{ old('notes') }}</textarea>
                @error('notes')<p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>@enderror
            </div>
        </div>
    </div>

    {{-- ─── ACCIONES DEL FORMULARIO ───────────────────────────────────── --}}
    <div class="flex items-center justify-between pt-2">
        <a href="{{ route('products.index') }}"
           class="px-5 py-2.5 text-sm font-medium text-slate-500 hover:text-slate-700 transition-colors">
            Cancelar
        </a>
        <button type="submit"
                class="inline-flex items-center gap-2 px-6 py-2.5 text-sm font-semibold text-white bg-indigo-600 rounded-xl hover:bg-indigo-700 active:scale-95 transition-all shadow-md shadow-indigo-500/20 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
            </svg>
            Guardar Referencia
        </button>
    </div>

</form>

@endsection