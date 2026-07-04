@extends('layouts.app')

@section('title', 'Editar Material')
@section('header', 'Editar: ' . $material->name)

@section('content')

{{-- ─── ENCABEZADO Y RETORNO ────────────────────────────────────────── --}}
<div class="flex items-center justify-between mb-8 max-w-2xl mx-auto">
    <div>
        <h2 class="text-xl font-semibold text-slate-800">Modificar Materia Prima</h2>
        <p class="text-sm text-slate-500 mt-0.5">Actualiza los datos, métricas de inventario y configuración de este insumo.</p>
    </div>
    <a href="{{ route('raw-materials.index') }}"
       class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium text-slate-600 bg-white border border-slate-200 rounded-lg hover:bg-slate-50 hover:border-slate-300 transition-all">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
        </svg>
        Volver
    </a>
</div>

{{-- ─── FORMULARIO DE EDICIÓN ────────────────────────────────────────── --}}
<div class="max-w-2xl mx-auto">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        
        {{-- Cabecera con acción de eliminación --}}
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100 bg-slate-50/70">
            <h3 class="text-sm font-semibold text-slate-700 flex items-center gap-2">
                <svg class="w-4 h-4 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                </svg>
                Ficha Técnica
            </h3>
            <form action="{{ route('raw-materials.destroy', $material->id) }}" method="POST" 
                  onsubmit="return confirm('¿Está seguro de eliminar este material? Esta acción no se puede deshacer.');">
                @csrf
                @method('DELETE')
                <button type="submit" class="text-xs font-semibold text-rose-600 hover:text-rose-700 transition-all">
                    Eliminar material
                </button>
            </form>
        </div>

        <form action="{{ route('raw-materials.update', $material->id) }}" method="POST" class="p-6 space-y-5">
            @csrf
            @method('PUT')

            {{-- Clasificación --}}
            <div>
                <label for="type_material_id" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                    Clasificación <span class="text-red-400">*</span>
                </label>
                <select name="type_material_id" id="type_material_id" required
                        class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 font-medium focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 transition-all">
                    @foreach($typeMaterials as $type)
                        <option value="{{ $type->id }}" {{ old('type_material_id', $material->type_material_id) == $type->id ? 'selected' : '' }}>
                            {{ $type->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Nombre --}}
            <div>
                <label for="name" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                    Nombre del Material <span class="text-red-400">*</span>
                </label>
                <input type="text" name="name" id="name" required value="{{ old('name', $material->name) }}"
                       class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 font-medium placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 transition-all">
            </div>

            {{-- Marca --}}
            <div>
                <label for="brand" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                    Marca / Proveedor
                </label>
                <input type="text" name="brand" id="brand" value="{{ old('brand', $material->brand) }}"
                       class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 font-medium placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 transition-all">
            </div>

            {{-- Fila Medidas --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="unit_type" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                        Tipo de Unidad <span class="text-red-400">*</span>
                    </label>
                    <select name="unit_type" id="unit_type" required
                            class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 font-medium focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 transition-all">
                        <option value="kg" {{ old('unit_type', $material->unit_type) == 'kg' ? 'selected' : '' }}>Kilogramos (kg)</option>
                        <option value="l" {{ old('unit_type', $material->unit_type) == 'l' ? 'selected' : '' }}>Litros (l)</option>
                        <option value="ml" {{ old('unit_type', $material->unit_type) == 'ml' ? 'selected' : '' }}>Mililitros (ml)</option>
                    </select>
                </div>
                <div>
                    <label for="volumen_unitario" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                        Contenido por Envase <span class="text-red-400">*</span>
                    </label>
                    <input type="number" name="volumen_unitario" id="volumen_unitario" required min="0.01" step="0.01"
                           value="{{ old('volumen_unitario', $material->volumen_unitario) }}"
                           class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 font-medium focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 transition-all">
                </div>
            </div>

            {{-- Alerta Stock --}}
            <div>
                <label for="min_alert_unidades" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                    Alerta de Stock Crítico <span class="text-red-400">*</span>
                </label>
                <div class="relative rounded-lg shadow-sm">
                    <input type="number" name="min_alert_unidades" id="min_alert_unidades" required min="0"
                           value="{{ old('min_alert_unidades', $material->min_alert_unidades) }}"
                           class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 font-data focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 transition-all">
                    <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none">
                        <span id="unit-badge" class="text-xs font-semibold text-slate-400 uppercase">uds</span>
                    </div>
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('raw-materials.index') }}" class="text-sm font-medium text-slate-500 hover:text-slate-700">Cancelar</a>
                <button type="submit" class="px-6 py-2.5 text-sm font-semibold text-white bg-indigo-600 rounded-xl hover:bg-indigo-700 transition-all shadow-md shadow-indigo-500/20">
                    Guardar Cambios
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    document.getElementById('unit_type').addEventListener('change', function() {
        const badge = document.getElementById('unit-badge');
        const val = this.value;
        badge.textContent = val === 'kg' ? 'blt' : (val === 'l' ? 'cnc' : 'env');
    });
    // Inicializar al cargar
    document.getElementById('unit_type').dispatchEvent(new Event('change'));
</script>

@endsection