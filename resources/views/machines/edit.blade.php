@extends('layouts.app')

@section('title', 'Editar Máquina')
@section('header', 'Control de Maquinaria')

@section('content')

{{-- ─── Encabezado ──────────────────────────────────────────────────── --}}
<div class="flex items-center justify-between mb-8">
    <div>
        <h2 class="text-xl font-semibold text-slate-800">Modificar Especificaciones</h2>
        <p class="text-sm text-slate-500 mt-0.5">
            Editando: <span class="font-semibold text-slate-700 uppercase">{{ $machine->name }}</span>
        </p>
    </div>
    <a href="{{ route('machines.index') }}"
       class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium text-slate-600 bg-white border border-slate-200 rounded-lg hover:bg-slate-50 hover:border-slate-300 transition-all">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
        </svg>
        Volver
    </a>
</div>

{{-- Banner de alertas globales por si falla la validación en el servidor --}}
@if ($errors->any())
    <div class="mb-5 p-4 bg-red-50 border-l-4 border-red-500 rounded-xl flex items-start gap-3">
        <svg class="w-5 h-5 text-red-500 mt-0.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
        </svg>
        <div>
            <h4 class="text-sm font-semibold text-red-800">Por favor corrige los siguientes errores:</h4>
            <ul class="mt-1 list-disc list-inside text-xs text-red-700 space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif

<form action="{{ route('machines.update', $machine->id) }}" method="POST" class="space-y-5">
    @csrf
    @method('PUT')

    {{-- ─── Identificación y Clasificación ───────────────────────────── --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="flex items-center gap-3 px-6 py-4 border-b border-slate-100 bg-slate-50/70">
            <div class="w-6 h-6 rounded-md bg-indigo-100 flex items-center justify-center">
                <svg class="w-3.5 h-3.5 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
            </div>
            <h3 class="text-sm font-semibold text-slate-700">Identificación y Clasificación</h3>
        </div>
        <div class="p-6 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-5">

            <div>
                <label for="name" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                    Nombre / Identificador <span class="text-red-400 normal-case font-normal">*</span>
                </label>
                <input type="text" name="name" id="name" required
                       value="{{ old('name', $machine->name) }}"
                       class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 uppercase focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 transition-all @error('name') border-red-300 bg-red-50/50 @enderror">
                @error('name')<p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>@enderror
            </div>

            {{-- AGREGADO: Campo brand ausente --}}
            <div>
                <label for="brand" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                    Marca / Fabricante <span class="text-red-400 normal-case font-normal">*</span>
                </label>
                <input type="text" name="brand" id="brand" required 
                       value="{{ old('brand', $machine->brand) }}"
                       placeholder="Ej: Schneider"
                       class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 transition-all @error('brand') border-red-300 @enderror">
                @error('brand')<p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="model" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                    Modelo Técnico
                </label>
                <input type="text" name="model" id="model"
                       value="{{ old('model', $machine->model) }}"
                       class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 transition-all @error('model') border-red-300 @enderror">
                @error('model')<p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>@enderror
            </div>

            {{-- AGREGADO: Selector de tipo de maquinaria dinámico --}}
            <div>
                <label for="type" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                    Tipo de Maquinaria <span class="text-red-400 normal-case font-normal">*</span>
                </label>
                <select name="type" id="type" required
                        class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 transition-all @error('type') border-red-300 @enderror">
                    <option value="extrusora" {{ old('type', $machine->type) == 'extrusora' ? 'selected' : '' }}>Extrusora</option>
                    <option value="molino" {{ old('type', $machine->type) == 'molino' ? 'selected' : '' }}>Molino</option>
                    <option value="mezcladora" {{ old('type', $machine->type) == 'mezcladora' ? 'selected' : '' }}>Mezcladora</option>
                    <option value="sopladora" {{ old('type', $machine->type) == 'sopladora' ? 'selected' : '' }}>Sopladora</option>
                </select>
                @error('type')<p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>@enderror
            </div>

        </div>
    </div>

    {{-- ─── Especificaciones del husillo ────────────────────────────── --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="flex items-center gap-3 px-6 py-4 border-b border-slate-100 bg-slate-50/70">
            <div class="w-6 h-6 rounded-md bg-slate-200 flex items-center justify-center">
                <svg class="w-3.5 h-3.5 text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M7 20l4-16m2 16l4-16M6 9h14M4 15h14"/>
                </svg>
            </div>
            <h3 class="text-sm font-semibold text-slate-700">Especificaciones del Husillo</h3>
            <span class="ml-auto text-xs text-slate-400 font-medium">Opcional</span>
        </div>
        <div class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-5">

            <div>
                <label for="screw_diameter_mm" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                    Diámetro
                </label>
                <div class="relative">
                    <input type="number" name="screw_diameter_mm" id="screw_diameter_mm"
                           step="0.01" min="0.01"
                           value="{{ old('screw_diameter_mm', $machine->screw_diameter_mm) }}"
                           class="w-full px-3.5 py-2.5 pr-12 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 font-data focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 transition-all @error('screw_diameter_mm') border-red-300 @enderror">
                    <span class="absolute right-3.5 top-1/2 -translate-y-1/2 text-xs text-slate-400 font-medium pointer-events-none">mm</span>
                </div>
                @error('screw_diameter_mm')<p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="screw_ratio" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                    Relación L/D
                </label>
                <input type="text" name="screw_ratio" id="screw_ratio"
                       value="{{ old('screw_ratio', $machine->screw_ratio) }}"
                       class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 font-data focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 transition-all @error('screw_ratio') border-red-300 @enderror">
                @error('screw_ratio')<p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>@enderror
            </div>

        </div>
    </div>

    {{-- ─── AGREGADO: Frecuencias de Control de Mantenimiento ─────────── --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="flex items-center gap-3 px-6 py-4 border-b border-slate-100 bg-slate-50/70">
            <div class="w-6 h-6 rounded-md bg-amber-100 flex items-center justify-center">
                <svg class="w-3.5 h-3.5 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <h3 class="text-sm font-semibold text-slate-700">Frecuencias de Control de Mantenimiento</h3>
        </div>
        <div class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-5">

            <div>
                <label for="maintenance_frequency_days" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                    Mantenimiento General <span class="text-red-400 normal-case font-normal">*</span>
                </label>
                <div class="relative">
                    <input type="number" name="maintenance_frequency_days" id="maintenance_frequency_days" required
                           step="1" min="1" value="{{ old('maintenance_frequency_days', $machine->maintenance_frequency_days) }}"
                           class="w-full px-3.5 py-2.5 pr-16 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 font-data focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 transition-all @error('maintenance_frequency_days') border-red-300 @enderror">
                    <span class="absolute right-3.5 top-1/2 -translate-y-1/2 text-xs text-slate-400 font-medium pointer-events-none">días</span>
                </div>
                @error('maintenance_frequency_days')<p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="Oil_Change_frecuency_days" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                    Cambio de Aceite Extrusora <span class="text-red-400 normal-case font-normal">*</span>
                </label>
                <div class="relative">
                    <input type="number" name="Oil_Change_frecuency_days" id="Oil_Change_frecuency_days" required
                           step="1" min="1" value="{{ old('Oil_Change_frecuency_days', $machine->Oil_Change_frecuency_days ?? 180) }}"
                           class="w-full px-3.5 py-2.5 pr-16 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 font-data focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 transition-all @error('Oil_Change_frecuency_days') border-red-300 @enderror">
                    <span class="absolute right-3.5 top-1/2 -translate-y-1/2 text-xs text-slate-400 font-medium pointer-events-none">días</span>
                </div>
                @error('Oil_Change_frecuency_days')<p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>@enderror
            </div>

        </div>
    </div>

    {{-- ─── AGREGADO: Historial de Fechas Iniciales ───────────────────── --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="flex items-center gap-3 px-6 py-4 border-b border-slate-100 bg-slate-50/70">
            <div class="w-6 h-6 rounded-md bg-blue-100 flex items-center justify-center">
                <svg class="w-3.5 h-3.5 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
            </div>
            <h3 class="text-sm font-semibold text-slate-700">Historial de Fechas</h3>
            <span class="ml-auto text-xs text-slate-400 font-medium">Opcional</span>
        </div>
        <div class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-5">

            <div>
                <label for="last_maintenance_at" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                    Último Mantenimiento General
                </label>
                <input type="date" name="last_maintenance_at" id="last_maintenance_at" 
                       value="{{ old('last_maintenance_at', $machine->last_maintenance_at ? \Carbon\Carbon::parse($machine->last_maintenance_at)->format('Y-m-d') : '') }}"
                       class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 transition-all @error('last_maintenance_at') border-red-300 @enderror">
                @error('last_maintenance_at')<p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="last_OilChange_at" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                    Último Cambio de Aceite
                </label>
                <input type="date" name="last_OilChange_at" id="last_OilChange_at" 
                       value="{{ old('last_OilChange_at', $machine->last_OilChange_at ? \Carbon\Carbon::parse($machine->last_OilChange_at)->format('Y-m-d') : '') }}"
                       class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 transition-all @error('last_OilChange_at') border-red-300 @enderror">
                @error('last_OilChange_at')<p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>@enderror
            </div>

        </div>
    </div>

    {{-- ─── Estado operativo ────────────────────────────────────────── --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="flex items-center gap-3 px-6 py-4 border-b border-slate-100 bg-slate-50/70">
            <div class="w-6 h-6 rounded-md bg-emerald-100 flex items-center justify-center">
                <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <h3 class="text-sm font-semibold text-slate-700">Estado Operativo</h3>
        </div>
        <div class="p-6">
            <div class="grid grid-cols-3 gap-3">

                <label class="relative cursor-pointer">
                    <input type="radio" name="status" value="activa" class="peer sr-only"
                           {{ old('status', $machine->status) === 'activa' ? 'checked' : '' }}>
                    <div class="flex flex-col items-center gap-2 p-4 rounded-xl border-2 border-slate-200
                                peer-checked:border-emerald-400 peer-checked:bg-emerald-50
                                hover:border-slate-300 transition-all cursor-pointer text-center">
                        <span class="w-3 h-3 rounded-full bg-emerald-400"></span>
                        <span class="text-xs font-semibold text-slate-700">Activa</span>
                    </div>
                </label>

                <label class="relative cursor-pointer">
                    <input type="radio" name="status" value="mantenimiento" class="peer sr-only"
                           {{ old('status', $machine->status) === 'mantenimiento' ? 'checked' : '' }}>
                    <div class="flex flex-col items-center gap-2 p-4 rounded-xl border-2 border-slate-200
                                peer-checked:border-amber-400 peer-checked:bg-amber-50
                                hover:border-slate-300 transition-all cursor-pointer text-center">
                        <span class="w-3 h-3 rounded-full bg-amber-400"></span>
                        <span class="text-xs font-semibold text-slate-700">Mantenimiento</span>
                    </div>
                </label>

                <label class="relative cursor-pointer">
                    <input type="radio" name="status" value="inactiva" class="peer sr-only"
                           {{ old('status', $machine->status) === 'inactiva' ? 'checked' : '' }}>
                    <div class="flex flex-col items-center gap-2 p-4 rounded-xl border-2 border-slate-200
                                peer-checked:border-rose-400 peer-checked:bg-rose-50
                                hover:border-slate-300 transition-all cursor-pointer text-center">
                        <span class="w-3 h-3 rounded-full bg-rose-400"></span>
                        <span class="text-xs font-semibold text-slate-700">Inactiva</span>
                    </div>
                </label>

            </div>
            @error('status')<p class="mt-2 text-xs text-red-500">{{ $message }}</p>@enderror
        </div>
    </div>

    {{-- ─── Acciones ─────────────────────────────────────────────────── --}}
    <div class="flex items-center justify-between pt-2">
        <a href="{{ route('machines.index') }}"
           class="px-5 py-2.5 text-sm font-medium text-slate-500 hover:text-slate-700 transition-colors">
            Cancelar
        </a>
        <button type="submit"
            class="inline-flex items-center gap-2 px-6 py-2.5 text-sm font-semibold text-white bg-indigo-600 rounded-xl hover:bg-indigo-700 active:scale-95 transition-all shadow-md shadow-indigo-500/20 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
            </svg>
            Actualizar Cambios
        </button>
    </div>

</form>

@endsection