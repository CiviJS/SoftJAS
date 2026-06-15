@extends('layouts.app')

@section('title', 'Añadir Nueva Materia Prima')
@section('header', 'Catálogo de Materia Prima')

@section('content')

{{-- ─── ENCABEZADO Y ACCIÓN DE RETORNO ───────────────────────────────── --}}
<div class="flex items-center justify-between mb-8 max-w-2xl mx-auto">
    <div>
        <h2 class="text-xl font-semibold text-slate-800">Registrar Nuevo Insumo / Material</h2>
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

            {{-- NUEVO: Clasificación o Tipo de Material (Dinámico) --}}
            <div>
                <label for="type_material_id" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                    Clasificación del Material <span class="text-red-400 normal-case font-normal">*</span>
                </label>
                <select name="type_material_id" id="type_material_id" required
                        class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 font-medium focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 transition-all @error('type_material_id') border-red-300 bg-red-50/50 @enderror">
                    <option value="">-- Seleccione el Tipo de Insumo --</option>
                    @foreach($typeMaterials as $type)
                        <option value="{{ $type->id }}" {{ old('type_material_id') == $type->id ? 'selected' : '' }}>
                            {{ $type->name }}
                        </option>
                    @endforeach
                </select>
                @error('type_material_id')<p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>@enderror
            </div>

            {{-- Nombre del Material --}}
            <div>
                <label for="name" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                    Nombre del Material <span class="text-red-400 normal-case font-normal">*</span>
                </label>
                <input type="text" name="name" id="name" required value="{{ old('name') }}"
                       placeholder="Ej. Pintura Nitrocelulosa Azul Rey, Aceite Hidráulico ISO 68..." 
                       class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 font-medium placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 transition-all @error('name') border-red-300 bg-red-50/50 @enderror">
                @error('name')<p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>@enderror
            </div>

            {{-- Marca / Proveedor --}}
            <div>
                <label for="brand" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                    Marca / Proveedor <span class="normal-case font-normal text-slate-400 ml-1">Opcional</span>
                </label>
                <input type="text" name="brand" id="brand" value="{{ old('brand') }}"
                       placeholder="Ej. Pintuco, Mobil, Esenttia, Genérico" 
                       class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 font-medium placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 transition-all @error('brand') border-red-300 bg-red-50/50 @enderror">
                @error('brand')<p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>@enderror
            </div>

            {{-- Fila con Configuración de Medidas Métricas --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                {{-- Tipo de Unidad --}}
                <div>
                    <label for="unit_type" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                        Tipo de Unidad <span class="text-red-400 normal-case font-normal">*</span>
                    </label>
                    <select name="unit_type" id="unit_type" required
                            class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 font-medium focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 transition-all @error('unit_type') border-red-300 @enderror">
                        <option value="kg" {{ old('unit_type') == 'kg' ? 'selected' : '' }}>Kilogramos (kg) - Sólidos / Resinas</option>
                        <option value="l" {{ old('unit_type') == 'l' ? 'selected' : '' }}>Litros (l) - Aceites / Líquidos Mayores</option>
                        <option value="ml" {{ old('unit_type') == 'ml' ? 'selected' : '' }}>Mililitros (ml) - Aditivos / Químicos Cortos</option>
                    </select>
                    @error('unit_type')<p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>@enderror
                </div>

                {{-- Contenido Unitario Individual --}}
                <div>
                    <label for="volumen_unitario" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                        Contenido por Envase <span class="text-red-400 normal-case font-normal">*</span>
                    </label>
                    <input type="number" name="volumen_unitario" id="volumen_unitario" required min="0.01" step="0.01"
                           value="{{ old('volumen_unitario') }}" placeholder="Ej: 25.00 o 20.00"
                           class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 font-data focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 transition-all @error('volumen_unitario') border-red-300 bg-red-50/50 @enderror">
                    @error('volumen_unitario')<p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>@enderror
                </div>
            </div>

            {{-- Alerta de Stock Mínimo --}}
            <div>
                <label for="min_alert_unidades" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                    Alerta de Stock Mínimo Crítico <span class="text-red-400 normal-case font-normal">*</span>
                </label>
                <div class="relative rounded-lg shadow-sm">
                    <input type="number" name="min_alert_unidades" id="min_alert_unidades" required min="0" 
                           value="{{ old('min_alert_unidades', 5) }}"
                           class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 font-data placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 transition-all @error('min_alert_unidades') border-red-300 bg-red-50/50 @enderror">
                    <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none">
                        <span id="unit-badge" class="text-xs font-semibold text-slate-400 uppercase">uds</span>
                    </div>
                </div>
                <p class="text-xs text-slate-400 mt-1.5">El sistema activará la alerta visual cuando las existencias físicas en envases (bultos, canecas o botes) bajen de este valor.</p>
                @error('min_alert_unidades')<p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>@enderror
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

{{-- Script de Dinamismo en Interfaz --}}
<script>
    document.getElementById('unit_type').addEventListener('change', function() {
        const badge = document.getElementById('unit-badge');
        const selectedValue = this.value;
        
        if (selectedValue === 'kg') {
            badge.textContent = 'blt'; // Si es sólido, la unidad física son bultos
        } else if (selectedValue === 'l') {
            badge.textContent = 'cnc'; // Si es líquido mayor, son canecas o botes
        } else {
            badge.textContent = 'env'; // Si son mililitros, envases sueltos
        }
    });
    
    // Disparar el evento inicialmente para que cargue el estado por defecto (kg -> blt)
    document.getElementById('unit_type').dispatchEvent(new Event('change'));
</script>

@endsection