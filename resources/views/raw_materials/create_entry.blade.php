@extends('layouts.app')

@section('title', 'Registrar Ingreso de Materia Prima')
@section('header', 'Operaciones de Almacén')

@section('content')

{{-- ─── ENCABEZADO Y CONTROL DE RETORNO ──────────────────────────────── --}}
<div class="flex items-center justify-between mb-8 max-w-2xl mx-auto">
    <div>
        <h2 class="text-xl font-semibold text-slate-800">Registrar Ingreso de Materia Prima</h2>
        <p class="text-sm text-slate-500 mt-0.5">Aumenta las existencias en bodega y genera un movimiento de auditoría.</p>
    </div>
    <a href="{{ route('raw-materials.index') }}"
       class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium text-slate-600 bg-white border border-slate-200 rounded-lg hover:bg-slate-50 hover:border-slate-300 transition-all">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
        </svg>
        Volver
    </a>
</div>

{{-- ─── FORMULARIO DE LOGÍSTICA DE ENTRADA ───────────────────────────── --}}
<form action="{{ route('raw-materials.store-entry') }}" method="POST" class="space-y-5 max-w-2xl mx-auto">
    @csrf

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        
        {{-- Cabecera del Módulo --}}
        <div class="flex items-center gap-3 px-6 py-4 border-b border-slate-100 bg-slate-50/70">
            <div class="w-6 h-6 rounded-md bg-indigo-100 flex items-center justify-center">
                <svg class="w-3.5 h-3.5 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" />
                </svg>
            </div>
            <h3 class="text-sm font-semibold text-slate-700">Manifiesto de Carga y Recepción</h3>
        </div>

        <div class="p-6 space-y-5">
            {{-- Materia Prima que Ingresa --}}
            <div>
                <label for="raw_material_id" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                    Materia Prima que Ingresa <span class="text-red-400 normal-case font-normal">*</span>
                </label>
                <div class="relative">
                    <select name="raw_material_id" id="raw_material_id" required 
                            class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 font-medium appearance-none focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 transition-all @error('raw_material_id') border-red-300 bg-red-50/50 @enderror">
                        <option value="" class="text-slate-400">-- Seleccione un material del inventario --</option>
                        @foreach($materials as $material)
                            <option value="{{ $material->id }}" {{ old('raw_material_id') == $material->id ? 'selected' : '' }}>
                                {{ $material->name }} {{ $material->brand ? "[Marca: $material->brand]" : '' }}
                            </option>
                        @endforeach
                    </select>
                    <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none text-slate-400">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                        </svg>
                    </div>
                </div>
                @error('raw_material_id')<p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>@enderror
            </div>

            {{-- Métricas de Cantidad (Misma Fila) --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                {{-- Cantidad de Bultos --}}
                <div>
                    <label for="quantity_bultos" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                        Cantidad de Bultos <span class="text-red-400 normal-case font-normal">*</span>
                    </label>
                    <div class="relative rounded-lg shadow-sm">
                        <input type="number" name="quantity_bultos" id="quantity_bultos" required min="1" 
                               value="{{ old('quantity_bultos') }}" placeholder="Ej: 40"
                               class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 font-data placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 transition-all @error('quantity_bultos') border-red-300 bg-red-50/50 @enderror">
                        <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none">
                            <span class="text-xs font-medium text-slate-400">blt</span>
                        </div>
                    </div>
                    @error('quantity_bultos')<p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>@enderror
                </div>

                {{-- Peso Total Kg --}}
                <div>
                    <label for="quantity_kg" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                        Peso Total en Kilogramos <span class="text-red-400 normal-case font-normal">*</span>
                    </label>
                    <div class="relative rounded-lg shadow-sm">
                        <input type="number" name="quantity_kg" id="quantity_kg" required step="0.01" min="0.01" 
                               value="{{ old('quantity_kg') }}" placeholder="Ej: 1000.00"
                               class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 font-data placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 transition-all @error('quantity_kg') border-red-300 bg-red-50/50 @enderror">
                        <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none">
                            <span class="text-xs font-medium text-slate-400">kg</span>
                        </div>
                    </div>
                    @error('quantity_kg')<p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>@enderror
                </div>
            </div>

            {{-- Origen e Historial Temporal (Misma Fila) --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                {{-- Origen / Proveedor --}}
                <div>
                    <label for="destination_or_source" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                        Origen / Proveedor <span class="text-red-400 normal-case font-normal">*</span>
                    </label>
                    <input type="text" name="destination_or_source" id="destination_or_source" required 
                           value="{{ old('destination_or_source') }}" placeholder="Ej: Esenttia, Sabic, Lote X"
                           class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 font-medium placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 transition-all @error('destination_or_source') border-red-300 bg-red-50/50 @enderror">
                    @error('destination_or_source')<p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>@enderror
                </div>

                {{-- Fecha de Recepción --}}
                <div>
                    <label for="movement_date" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                        Fecha de Recepción <span class="text-red-400 normal-case font-normal">*</span>
                    </label>
                    <input type="date" name="movement_date" id="movement_date" required 
                           value="{{ old('movement_date', date('Y-m-d')) }}"
                           class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 font-data focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 transition-all @error('movement_date') border-red-300 bg-red-50/50 @enderror">
                    @error('movement_date')<p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>@enderror
                </div>
            </div>

            {{-- Notas u Observaciones --}}
            <div>
                <label for="notes" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                    Notas u Observaciones <span class="normal-case font-normal text-slate-400 ml-1">Opcional</span>
                </label>
                <textarea name="notes" id="notes" rows="3" 
                          placeholder="Detalles del estado de la carga, número de factura o remisión..."
                          class="w-full px-3.5 py-3 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 transition-all resize-none leading-relaxed @error('notes') border-red-300 @enderror">{{ old('notes') }}</textarea>
                @error('notes')<p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>@enderror
            </div>
        </div>
    </div>

    {{-- ─── BOTONES DE ACCIÓN PRINCIPALES ────────────────────────────────── --}}
    <div class="flex items-center justify-between pt-2">
        <a href="{{ route('raw-materials.index') }}" 
           class="text-sm font-medium text-slate-500 hover:text-slate-700 transition-colors">
            Cancelar
        </a>
        <button type="submit" 
                class="inline-flex items-center gap-2 px-6 py-2.5 text-sm font-semibold text-white bg-indigo-600 rounded-xl hover:bg-indigo-700 active:scale-95 transition-all shadow-md shadow-indigo-500/20 focus:outline-none focus:ring-2 focus:ring-indigo-500">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
            </svg>
            Procesar Entrada
        </button>
    </div>
</form>

@endsection