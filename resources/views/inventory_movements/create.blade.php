@extends('layouts.app')

@section('title', 'Registrar Movimiento')
@section('header', 'Operaciones de Inventario')

@section('content')

{{-- ─── Encabezado ──────────────────────────────────────────────────── --}}
<div class="flex items-center justify-between mb-8">
    <div>
        <h2 class="text-xl font-semibold text-slate-800">Registrar Movimiento</h2>
        <p class="text-sm text-slate-500 mt-0.5">Afecta los niveles de stock de forma automática.</p>
    </div>
    <a href="{{ route('inventory.movements.index') }}"
       class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium text-slate-600 bg-white border border-slate-200 rounded-lg hover:bg-slate-50 hover:border-slate-300 transition-all">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
        </svg>
        Volver
    </a>
</div>

<form action="{{ route('inventory.movements.store') }}" method="POST" class="space-y-5">
    @csrf

    {{-- ─── PASO 1: Tipo de operación ───────────────────────────────── --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">

        <div class="flex items-center gap-3 px-6 py-4 border-b border-slate-100 bg-slate-50/70">
            <div class="w-6 h-6 rounded-md bg-indigo-100 flex items-center justify-center">
                <svg class="w-3.5 h-3.5 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M7 16V4m0 0L3 8m4-4l4 4m6 0v12m0 0l4-4m-4 4l-4-4" />
                </svg>
            </div>
            <h3 class="text-sm font-semibold text-slate-700">Tipo de Operación</h3>
        </div>

        <div class="p-6">
            {{-- Selector visual de tipo (reemplaza el <select> original) --}}
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3" id="type-selector">

                {{-- Consumo MP --}}
                <label class="relative cursor-pointer">
                    <input type="radio" name="type" value="salida_mp" class="peer sr-only"
                           onchange="toggleFormFields()"
                           {{ old('type') === 'salida_mp' ? 'checked' : '' }}>
                    <div class="flex flex-col gap-2 p-4 rounded-xl border-2 border-slate-200 bg-white
                                peer-checked:border-amber-400 peer-checked:bg-amber-50
                                hover:border-slate-300 hover:bg-slate-50 transition-all cursor-pointer">
                        <div class="w-8 h-8 rounded-lg bg-amber-100 peer-checked:bg-amber-200 flex items-center justify-center">
                            <svg class="w-4 h-4 text-amber-700" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7" />
                            </svg>
                        </div>
                        <div>
                            <p class="text-sm font-semibold text-slate-700">Consumo MP</p>
                            <p class="text-xs text-slate-500 mt-0.5 leading-snug">Salida de materia prima para extrusión</p>
                        </div>
                    </div>
                    {{-- Indicador de seleccionado --}}
                    <div class="absolute top-3 right-3 w-4 h-4 rounded-full border-2 border-slate-300
                                peer-checked:border-amber-500 peer-checked:bg-amber-500
                                flex items-center justify-center transition-all">
                        <svg class="w-2.5 h-2.5 text-white opacity-0 peer-checked:opacity-100" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                        </svg>
                    </div>
                </label>

                {{-- Producción PT --}}
                <label class="relative cursor-pointer">
                    <input type="radio" name="type" value="entrada_pt" class="peer sr-only"
                           onchange="toggleFormFields()"
                           {{ old('type') === 'entrada_pt' ? 'checked' : '' }}>
                    <div class="flex flex-col gap-2 p-4 rounded-xl border-2 border-slate-200 bg-white
                                peer-checked:border-blue-400 peer-checked:bg-blue-50
                                hover:border-slate-300 hover:bg-slate-50 transition-all cursor-pointer">
                        <div class="w-8 h-8 rounded-lg bg-blue-100 flex items-center justify-center">
                            <svg class="w-4 h-4 text-blue-700" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" />
                            </svg>
                        </div>
                        <div>
                            <p class="text-sm font-semibold text-slate-700">Producción PT</p>
                            <p class="text-xs text-slate-500 mt-0.5 leading-snug">Ingreso de producto terminado a bodega</p>
                        </div>
                    </div>
                    <div class="absolute top-3 right-3 w-4 h-4 rounded-full border-2 border-slate-300
                                peer-checked:border-blue-500 peer-checked:bg-blue-500
                                flex items-center justify-center transition-all">
                        <svg class="w-2.5 h-2.5 text-white opacity-0 peer-checked:opacity-100" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                        </svg>
                    </div>
                </label>

                {{-- Despacho PT --}}
                <label class="relative cursor-pointer">
                    <input type="radio" name="type" value="salida_pt" class="peer sr-only"
                           onchange="toggleFormFields()"
                           {{ old('type') === 'salida_pt' ? 'checked' : '' }}>
                    <div class="flex flex-col gap-2 p-4 rounded-xl border-2 border-slate-200 bg-white
                                peer-checked:border-rose-400 peer-checked:bg-rose-50
                                hover:border-slate-300 hover:bg-slate-50 transition-all cursor-pointer">
                        <div class="w-8 h-8 rounded-lg bg-rose-100 flex items-center justify-center">
                            <svg class="w-4 h-4 text-rose-700" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4" />
                            </svg>
                        </div>
                        <div>
                            <p class="text-sm font-semibold text-slate-700">Despacho PT</p>
                            <p class="text-xs text-slate-500 mt-0.5 leading-snug">Salida de producto a cliente o traslado</p>
                        </div>
                    </div>
                    <div class="absolute top-3 right-3 w-4 h-4 rounded-full border-2 border-slate-300
                                peer-checked:border-rose-500 peer-checked:bg-rose-500
                                flex items-center justify-center transition-all">
                        <svg class="w-2.5 h-2.5 text-white opacity-0 peer-checked:opacity-100" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                        </svg>
                    </div>
                </label>

            </div>
            @error('type')
                <p class="mt-2 text-xs text-red-500 flex items-center gap-1">
                    <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                    {{ $message }}
                </p>
            @enderror
        </div>
    </div>

    {{-- ─── PASO 2: Recurso (MP o PT, condicional) ──────────────────── --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden" id="section_raw_material_card"
         style="{{ old('type') === 'salida_mp' ? '' : 'display:none' }}">
        <div class="flex items-center gap-3 px-6 py-4 border-b border-slate-100 bg-slate-50/70">
            <div class="w-6 h-6 rounded-md bg-amber-100 flex items-center justify-center">
                <svg class="w-3.5 h-3.5 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                </svg>
            </div>
            <h3 class="text-sm font-semibold text-slate-700">Materia Prima / Resina</h3>
        </div>
        <div class="p-6">
            <label for="raw_material_id" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                Seleccionar resina o pigmento <span class="text-red-400 normal-case font-normal">*</span>
            </label>
            <select name="raw_material_id" id="raw_material_id"
                class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 transition-all @error('raw_material_id') border-red-300 bg-red-50/50 @enderror">
                <option value="">— Seleccione la resina o pigmento —</option>
                @foreach($materials as $material)
                    <option value="{{ $material->id }}" {{ old('raw_material_id') == $material->id ? 'selected' : '' }}>
                        {{ $material->name }}{{ $material->brand ? " · $material->brand" : '' }}
                    </option>
                @endforeach
            </select>
            @error('raw_material_id')<p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>@enderror
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden" id="section_product_card"
         style="{{ in_array(old('type'), ['entrada_pt','salida_pt']) ? '' : 'display:none' }}">
        <div class="flex items-center gap-3 px-6 py-4 border-b border-slate-100 bg-slate-50/70">
            <div class="w-6 h-6 rounded-md bg-blue-100 flex items-center justify-center">
                <svg class="w-3.5 h-3.5 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" />
                </svg>
            </div>
            <h3 class="text-sm font-semibold text-slate-700">Producto Terminado</h3>
        </div>
        <div class="p-6">
            <label for="product_id" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                Seleccionar producto <span class="text-red-400 normal-case font-normal">*</span>
            </label>
            <select name="product_id" id="product_id"
                class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 transition-all @error('product_id') border-red-300 bg-red-50/50 @enderror">
                <option value="">— Seleccione el producto —</option>
                @foreach($products as $product)
                    <option value="{{ $product->id }}" {{ old('product_id') == $product->id ? 'selected' : '' }}>
                        {{ $product->name }} ({{ $product->specification }})
                    </option>
                @endforeach
            </select>
            @error('product_id')<p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>@enderror
        </div>
    </div>

    {{-- ─── PASO 3: Cantidades ───────────────────────────────────────── --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="flex items-center gap-3 px-6 py-4 border-b border-slate-100 bg-slate-50/70">
            <div class="w-6 h-6 rounded-md bg-slate-200 flex items-center justify-center">
                <svg class="w-3.5 h-3.5 text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M7 20l4-16m2 16l4-16M6 9h14M4 15h14" />
                </svg>
            </div>
            <h3 class="text-sm font-semibold text-slate-700">Cantidades</h3>
        </div>
        <div class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-5">

            {{-- Bultos --}}
            <div>
                <label for="quantity_bultos" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                    Bultos / Paquetes <span class="text-red-400 normal-case font-normal">*</span>
                </label>
                <div class="relative">
                    <input type="number" name="quantity_bultos" id="quantity_bultos" required min="1"
                           value="{{ old('quantity_bultos') }}" placeholder="0"
                           class="w-full px-3.5 py-2.5 pr-12 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 font-data placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 transition-all @error('quantity_bultos') border-red-300 @enderror">
                    <span class="absolute right-3.5 top-1/2 -translate-y-1/2 text-xs text-slate-400 font-medium pointer-events-none">blt</span>
                </div>
                @error('quantity_bultos')<p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>@enderror
            </div>

            {{-- Peso kg (condicional) --}}
            <div id="field_kg" style="{{ old('type') === 'salida_mp' ? '' : 'display:none' }}">
                <label for="quantity_kg" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                    Peso Total <span class="text-red-400 normal-case font-normal">*</span>
                </label>
                <div class="relative">
                    <input type="number" name="quantity_kg" id="quantity_kg" step="0.01" min="0.01"
                           value="{{ old('quantity_kg') }}" placeholder="0.00"
                           class="w-full px-3.5 py-2.5 pr-10 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 font-data placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 transition-all @error('quantity_kg') border-red-300 @enderror">
                    <span class="absolute right-3.5 top-1/2 -translate-y-1/2 text-xs text-slate-400 font-medium pointer-events-none">kg</span>
                </div>
                @error('quantity_kg')<p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>@enderror
            </div>

        </div>
    </div>

    {{-- ─── PASO 4: Detalle del movimiento ──────────────────────────── --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="flex items-center gap-3 px-6 py-4 border-b border-slate-100 bg-slate-50/70">
            <div class="w-6 h-6 rounded-md bg-slate-200 flex items-center justify-center">
                <svg class="w-3.5 h-3.5 text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                </svg>
            </div>
            <h3 class="text-sm font-semibold text-slate-700">Detalle del Movimiento</h3>
        </div>
        <div class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-5">

            {{-- Origen / Destino --}}
            <div>
                <label for="destination_or_source" id="label_destination_or_source"
                       class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                    Origen / Destino <span class="text-red-400 normal-case font-normal">*</span>
                </label>
                <input type="text" name="destination_or_source" id="destination_or_source" required
                       value="{{ old('destination_or_source') }}"
                       placeholder="Ej: Turno Día, Banasan, Planta 1"
                       class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 transition-all @error('destination_or_source') border-red-300 @enderror">
                @error('destination_or_source')<p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>@enderror
            </div>

            {{-- Fecha --}}
            <div>
                <label for="movement_date" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                    Fecha del Movimiento <span class="text-red-400 normal-case font-normal">*</span>
                </label>
                <input type="date" name="movement_date" id="movement_date" required
                       value="{{ old('movement_date', date('Y-m-d')) }}"
                       class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 font-data focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 transition-all @error('movement_date') border-red-300 @enderror">
                @error('movement_date')<p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>@enderror
            </div>

            {{-- Notas --}}
            <div class="sm:col-span-2">
                <label for="notes" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                    Notas / Observaciones
                    <span class="normal-case font-normal text-slate-400 ml-1">Opcional</span>
                </label>
                <textarea name="notes" id="notes" rows="3"
                    placeholder="Lote, operario a cargo, número de remisión…"
                    class="w-full px-3.5 py-3 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 transition-all resize-none leading-relaxed">{{ old('notes') }}</textarea>
            </div>

        </div>
    </div>

    {{-- ─── Acciones ─────────────────────────────────────────────────── --}}
    <div class="flex items-center justify-between pt-2">
        <a href="{{ route('inventory.movements.index') }}"
           class="px-5 py-2.5 text-sm font-medium text-slate-500 hover:text-slate-700 transition-colors">
            Cancelar
        </a>
        <button type="submit"
            class="inline-flex items-center gap-2 px-6 py-2.5 text-sm font-semibold text-white bg-indigo-600 rounded-xl hover:bg-indigo-700 active:scale-95 transition-all shadow-md shadow-indigo-500/20 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
            </svg>
            Guardar movimiento
        </button>
    </div>

</form>

<script>
    function toggleFormFields() {
        const type = document.querySelector('input[name="type"]:checked')?.value || '';

        const rawCard  = document.getElementById('section_raw_material_card');
        const prodCard = document.getElementById('section_product_card');
        const fieldKg  = document.getElementById('field_kg');
        const labelDest = document.getElementById('label_destination_or_source');
        const inputDest = document.getElementById('destination_or_source');

        // Ocultar todo
        rawCard.style.display  = 'none';
        prodCard.style.display = 'none';
        fieldKg.style.display  = 'none';

        // Quitar requeridos
        document.getElementById('raw_material_id').required = false;
        document.getElementById('product_id').required      = false;
        document.getElementById('quantity_kg').required     = false;

        if (type === 'salida_mp') {
            rawCard.style.display = '';
            fieldKg.style.display = '';
            document.getElementById('raw_material_id').required = true;
            document.getElementById('quantity_kg').required     = true;
            labelDest.textContent = 'Destino (Turno / Máquina)';
            inputDest.placeholder = 'Ej: Turno Noche — Extrusora 1';

        } else if (type === 'entrada_pt') {
            prodCard.style.display = '';
            document.getElementById('product_id').required = true;
            labelDest.textContent = 'Origen (Planta / Máquina)';
            inputDest.placeholder = 'Ej: Selladora 1';

        } else if (type === 'salida_pt') {
            prodCard.style.display = '';
            document.getElementById('product_id').required = true;
            labelDest.textContent = 'Destino (Cliente / Municipio)';
            inputDest.placeholder = 'Ej: Banasan — Armenia';
        }
    }

    // Aplicar al cargar para conservar old() en caso de errores de validación
    document.addEventListener('DOMContentLoaded', toggleFormFields);
</script>

@endsection