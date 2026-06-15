@extends('layouts.app')

@section('title', 'Editar Material')
@section('header', 'Editar: ' . $material->name)

@section('content')

{{-- ─── ENCABEZADO Y CONTROL DE RETORNO ──────────────────────────────── --}}
<div class="flex items-center justify-between mb-8 max-w-2xl mx-auto">
    <div>
        <h2 class="text-xl font-semibold text-slate-800">Modificar Materia Prima / Insumo</h2>
        <p class="text-sm text-slate-500 mt-0.5">Actualiza la clasificación, las métricas críticas de alerta o los datos del proveedor.</p>
    </div>
    <a href="{{ route('raw-materials.index') }}"
       class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium text-slate-600 bg-white border border-slate-200 rounded-lg hover:bg-slate-50 hover:border-slate-300 transition-all">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
        </svg>
        Volver
    </a>
</div>

{{-- ─── CONTENEDOR DE FORMULARIOS UNIFICADOS ─────────────────────────── --}}
<div class="max-w-2xl mx-auto space-y-6">

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        
        {{-- Cabecera del Bloque con Acción de Desactivación Integrada --}}
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100 bg-slate-50/70">
            <div class="flex items-center gap-3">
                <div class="w-6 h-6 rounded-md bg-indigo-100 flex items-center justify-center">
                    <svg class="w-3.5 h-3.5 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                    </svg>
                </div>
                <h3 class="text-sm font-semibold text-slate-700">Configuración del Catálogo</h3>
            </div>
            
            {{-- Formulario de Destrucción Estilizado como Botón Secundario de Peligro --}}
            <form action="{{ route('raw-materials.destroy', $material->id) }}" method="POST" 
                  onsubmit="return confirm('¿Está seguro de desactivar este material? Esta acción lo ocultará del catálogo.');">
                @csrf
                @method('DELETE')
                <button type="submit" 
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-rose-600 bg-rose-50 border border-rose-100 rounded-md hover:bg-rose-100 hover:text-rose-700 transition-all">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                    Desactivar Material
                </button>
            </form>
        </div>

        {{-- Formulario Principal de Actualización --}}
        <form action="{{ route('raw-materials.update', $material->id) }}" method="POST" class="p-6 space-y-5">
            @csrf
            @method('PUT')

            {{-- Clasificación o Tipo de Material (Dinámico) --}}
            <div>
                <label for="type_material_id" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                    Clasificación del Material <span class="text-red-400 normal-case font-normal">*</span>
                </label>
                <select name="type_material_id" id="type_material_id" required
                        class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 font-medium focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 transition-all @error('type_material_id') border-red-300 bg-red-50/50 @enderror">
                    <option value="">-- Seleccione el Tipo de Insumo --</option>
                    @foreach($typeMaterials as $type)
                        <option value="{{ $type->id }}" {{ old('type_material_id', $material->type_material_id) == $type->id ? 'selected' : '' }}>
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
                <input type="text" name="name" id="name" required value="{{ old('name', $material->name) }}"
                       class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 font-medium placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 transition-all @error('name') border-red-300 bg-red-50/50 @enderror">
                @error('name')<p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>@enderror
            </div>

            {{-- Marca o Proveedor --}}
            <div>
                <label for="brand" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                    Marca / Proveedor <span class="normal-case font-normal text-slate-400 ml-1">Opcional</span>
                </label>
                <input type="text" name="brand" id="brand" value="{{ old('brand', $material->brand) }}"
                       placeholder="Ej: Dow Chemical / Braskem"
                       class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 font-medium placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 transition-all @error('brand') border-red-300 bg-red-50/50 @enderror">
                @error('brand')<p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>@enderror
            </div>

            {{-- Alerta de Stock Mínimo Dinámica --}}
            <div>
                <label for="min_alert_unidades" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                    Alerta de Stock Crítico Físico <span class="text-red-400 normal-case font-normal">*</span>
                </label>
                <div class="relative rounded-lg shadow-sm">
                    <input type="number" name="min_alert_unidades" id="min_alert_unidades" required 
                           value="{{ old('min_alert_unidades', $material->min_alert_unidades) }}" min="0"
                           class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 font-data placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 transition-all @error('min_alert_unidades') border-red-300 bg-red-50/50 @enderror">
                    <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none">
                        <span class="text-xs font-bold text-slate-400 uppercase">
                            @if($material->unit_type === 'kg') blt
                            @elseif($material->unit_type === 'l') cnc
                            @else env
                            @endif
                        </span>
                    </div>
                </div>
                <p class="mt-1.5 text-xs text-slate-400">El sistema disparará el estado de alerta en el inventario cuando las existencias sean iguales o menores a esta cantidad de envases físicos.</p>
                @error('min_alert_unidades')<p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>@enderror
            </div>

            {{-- Botón de Envío y Guardado --}}
            <div class="pt-4 border-t border-slate-100 flex justify-end">
                <button type="submit"
                        class="inline-flex items-center gap-2 px-6 py-2.5 text-sm font-semibold text-white bg-indigo-600 rounded-xl hover:bg-indigo-700 active:scale-95 transition-all shadow-md shadow-indigo-500/20 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                    Guardar Cambios
                </button>
            </div>
        </form>
    </div>
</div>

@endsection