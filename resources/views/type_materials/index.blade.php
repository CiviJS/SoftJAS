@extends('layouts.app')

@section('title', 'Configuración de Clasificaciones')
@section('header', 'Configuración del Sistema')

@section('content')

{{-- ─── COMPONENTE DE NOTIFICACIONES DE ÉXITO O ERROR ────────────────── --}}
@if(session('success'))
    <div class="mb-6 max-w-7xl mx-auto bg-emerald-50 border border-emerald-200 text-emerald-800 p-4 rounded-xl flex items-center gap-3 shadow-sm">
        <svg class="w-5 h-5 text-emerald-600 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        <span class="text-sm font-medium">{{ session('success') }}</span>
    </div>
@endif

@if(session('error'))
    <div class="mb-6 max-w-7xl mx-auto bg-rose-50 border border-rose-200 text-rose-800 p-4 rounded-xl flex items-center gap-3 shadow-sm">
        <svg class="w-5 h-5 text-rose-600 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
        </svg>
        <span class="text-sm font-medium">{{ session('error') }}</span>
    </div>
@endif

{{-- ─── ENCABEZADO PRINCIPAL ─────────────────────────────────────────── --}}
<div class="mb-8 max-w-7xl mx-auto flex items-center justify-between">
    <div>
        <h2 class="text-2xl font-bold text-slate-800">Clasificación de Materiales e Insumos</h2>
        <p class="text-sm text-slate-500 mt-0.5">Administra los tipos de objetos del catálogo (Madera, Lubricantes, Resinas) para modular los formularios de planta.</p>
    </div>
</div>

{{-- ─── PANEL GENERAL DE DOBLE COLUMNA ──────────────────────────────── --}}
<div class="grid grid-cols-1 lg:grid-cols-3 gap-8 max-w-7xl mx-auto items-start">
    
    {{-- COLUMNA IZQUIERDA: FORMULARIO DINÁMICO (CREAR / EDITAR) --}}
    <div class="lg:col-span-1 bg-white rounded-2xl border border-slate-200 shadow-sm sticky top-6 overflow-hidden">
        @php
            // Determinamos si estamos editando o creando basándonos en la existencia de la variable $typeMaterial
            $isEditing = isset($typeMaterial);
            $formAction = $isEditing ? route('type-materials.update', $typeMaterial->id) : route('type-materials.store');
        @endphp

        <div class="flex items-center gap-3 px-6 py-4 border-b border-slate-100 {{ $isEditing ? 'bg-amber-50/70' : 'bg-slate-50/70' }}">
            <div class="w-6 h-6 rounded-md {{ $isEditing ? 'bg-amber-100 text-amber-600' : 'bg-indigo-100 text-indigo-600' }} flex items-center justify-center">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    @if($isEditing)
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                    @else
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                    @endif
                </svg>
            </div>
            <h3 class="text-sm font-bold text-slate-700">
                {{ $isEditing ? 'Modificar Clasificación' : 'Nueva Clasificación' }}
            </h3>
        </div>

        <form action="{{ $formAction }}" method="POST" class="p-6 space-y-4">
            @csrf
            @if($isEditing)
                @method('PUT')
            @endif

            {{-- Nombre de la Clasificación --}}
            <div>
                <label for="name" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                    Nombre del Tipo <span class="text-red-400 normal-case font-normal">*</span>
                </label>
                <input type="text" name="name" id="name" required max="100"
                       value="{{ old('name', $isEditing ? $typeMaterial->name : '') }}" 
                       placeholder="Ej: Madera, Lubricantes, Filtros"
                       class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 font-medium placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 transition-all @error('name') border-red-300 bg-red-50/50 @enderror">
                @error('name')<p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>@enderror
            </div>

            {{-- Descripción Operativa --}}
            <div>
                <label for="description" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                    Descripción Breve <span class="normal-case font-normal text-slate-400 ml-1">Opcional</span>
                </label>
                <textarea name="description" id="description" rows="3" max="255"
                          placeholder="Propósito en planta o tipo de botes/unidades en que se recibe..."
                          class="w-full px-3.5 py-3 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 transition-all resize-none leading-relaxed @error('description') border-red-300 @enderror">{{ old('description', $isEditing ? $typeMaterial->description : '') }}</textarea>
                @error('description')<p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>@enderror
            </div>

            {{-- Botones del Formulario --}}
            <div class="flex items-center justify-end gap-3 pt-2">
                @if($isEditing)
                    <a href="{{ route('type-materials.index') }}" 
                       class="px-4 py-2 text-sm font-medium text-slate-500 hover:text-slate-700 transition-colors">
                        Cancelar
                    </a>
                @endif
                <button type="submit" 
                        class="px-5 py-2.5 text-sm font-semibold text-white rounded-xl transition-all shadow-md active:scale-95 focus:outline-none focus:ring-2 
                        {{ $isEditing ? 'bg-amber-500 hover:bg-amber-600 shadow-amber-500/20 focus:ring-amber-500' : 'bg-indigo-600 hover:bg-indigo-700 shadow-indigo-500/20 focus:ring-indigo-500' }}">
                    {{ $isEditing ? 'Actualizar Tipo' : 'Guardar Tipo' }}
                </button>
            </div>
        </form>
    </div>

    {{-- COLUMNA DERECHA: TABLA DE DATOS (ACTIVAS / PAPELERA) --}}
    <div class="lg:col-span-2 space-y-6">
        
        {{-- Pestaña Activas --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/50 flex items-center justify-between">
                <h3 class="text-sm font-bold text-slate-700 uppercase tracking-wider">Clasificaciones Activas ({{ $types->count() }})</h3>
            </div>
            
            @if($types->isEmpty())
                <div class="p-8 text-center text-slate-400 text-sm">
                    No hay clasificaciones de materiales registradas en este momento.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50 text-slate-500 uppercase text-[10px] font-bold tracking-wider border-b border-slate-100">
                                <th class="py-3 px-6">Clasificación</th>
                                <th class="py-3 px-6">Identificador (Slug)</th>
                                <th class="py-3 px-6">Descripción</th>
                                <th class="py-3 px-6 text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm text-slate-700 font-medium">
                            @foreach($types as $type)
                                <tr class="hover:bg-slate-50/80 transition-colors">
                                    <td class="py-3.5 px-6 font-semibold text-slate-800">{{ $type->name }}</td>
                                    <td class="py-3.5 px-6 font-mono text-xs text-indigo-500 bg-indigo-50/30 rounded px-1.5 py-0.5 inline-block mt-3 ml-6">{{ $type->slug }}</td>
                                    <td class="py-3.5 px-6 text-slate-500 max-w-xs truncate">{{ $type->description ?? 'Sin descripción' }}</td>
                                    <td class="py-3.5 px-6">
                                        <div class="flex items-center justify-center gap-3">
                                            {{-- Editar --}}
                                            <a href="{{ route('type-materials.edit', $type->id) }}" 
                                               class="text-slate-400 hover:text-amber-500 transition-colors" title="Editar tipo">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                                </svg>
                                            </a>
                                            {{-- SoftDelete Form --}}
                                            <form action="{{ route('type-materials.destroy', $type->id) }}" method="POST" onsubmit="return confirm('¿Está seguro de enviar esta clasificación a la papelera?');">
                                                @csrf
                                                @if(!$isEditing) @method('DELETE') @endif
                                                <button type="submit" class="text-slate-400 hover:text-rose-500 transition-colors" title="Mover a papelera">
                                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                    </svg>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        {{-- Panel Opcional: Papelera de Reciclaje (SoftDeletes) --}}
        @if(!$trashedTypes->isEmpty())
            <div class="bg-slate-50 rounded-2xl border border-slate-200 shadow-sm overflow-hidden border-dashed">
                <div class="px-6 py-4 border-b border-slate-200/60 bg-slate-100/60 flex items-center gap-2">
                    <svg class="w-4 h-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4" />
                    </svg>
                    <h3 class="text-xs font-bold text-slate-600 uppercase tracking-wider">Papelera de Reciclaje ({{ $trashedTypes->count() }})</h3>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <tbody class="divide-y divide-slate-200/60 text-sm text-slate-600 font-medium">
                            @foreach($trashedTypes as $trashed)
                                <tr class="bg-slate-50/40">
                                    <td class="py-3 px-6 line-through text-slate-400 font-semibold">{{ $trashed->name }}</td>
                                    <td class="py-3 px-6">
                                        <div class="flex items-center justify-end gap-4 pr-4">
                                            {{-- Restaurar --}}
                                            <form action="{{ route('type-materials.restore', $trashed->id) }}" method="POST">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="inline-flex items-center gap-1 text-xs font-semibold text-indigo-600 hover:text-indigo-700 bg-white border border-indigo-100 rounded-md px-2.5 py-1 shadow-sm hover:shadow transition-all">
                                                    Restaurar
                                                </button>
                                            </form>
                                            {{-- Borrado Permanente --}}
                                            <form action="{{ route('type-materials.force-delete', $trashed->id) }}" method="POST" onsubmit="return confirm('¿Peligro! ¿Desea eliminar este tipo permanentemente? Esta acción es irreversible y purgará los logs.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-xs font-semibold text-rose-500 hover:text-rose-700 transition-colors">
                                                    Eliminar Físicamente
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

    </div>
</div>

@endsection