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

        {{-- Forzar el tipo de movimiento requerido por el Service --}}
        <input type="hidden" name="type" value="entrada_mp">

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
                                {{-- Agregamos 'data-type' para leer el nombre de la clasificación dinámicamente --}}
                                <option value="{{ $material->id }}" 
                                        data-unit="{{ $material->unit_type }}"
                                        data-volumen="{{ $material->volumen_unitario }}" 
                                        data-type="{{ $material->typeMaterial->name ?? 'Sin Clasificar' }}"
                                        {{ old('raw_material_id') == $material->id ? 'selected' : '' }}>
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

                {{-- Contenedor de Información de Clasificación (Reactivo) --}}
                <div id="type_badge_container" class="hidden flex items-center gap-2 px-3.5 py-2 bg-slate-50 border border-slate-200/60 rounded-xl transition-all">
                    <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Clasificación:</span>
                    <span id="text_type_material" class="text-xs font-semibold text-indigo-600 bg-indigo-50 px-2 py-0.5 rounded-md border border-indigo-100">---</span>
                </div>

                {{-- Métricas de Cantidad Dinámicas (Misma Fila) --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    {{-- Cantidad Física Recibida --}}
                    <div>
                        <label id="label_cantidad" for="unidades" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                            Cantidad de Envases <span class="text-red-400 normal-case font-normal">*</span>
                        </label>
                        <div class="relative rounded-lg shadow-sm">
                            <input type="number" name="unidades" id="unidades" required min="1"
                                value="{{ old('unidades') }}" placeholder="Ej: 10"
                                class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 font-data placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 transition-all @error('unidades') border-red-300 bg-red-50/50 @enderror">
                            <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none">
                                <span id="badge_cantidad" class="text-xs font-semibold text-slate-400 uppercase">uds</span>
                            </div>
                        </div>
                        @error('unidades')<p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>@enderror
                    </div>

                    {{-- Volumen o Contenido Unitario Individual --}}
                    <div>
                        <label id="label_volumen" for="volumen_unitario" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                            Contenido por Envase <span class="text-red-400 normal-case font-normal">*</span>
                        </label>
                        <div class="relative rounded-lg shadow-sm">
                            <input type="number" name="volumen_unitario" id="volumen_unitario" required step="0.01" min="0.01" 
                                value="{{ old('volumen_unitario') }}" placeholder="Ej: 25.00"
                                class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 font-data placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 transition-all @error('volumen_unitario') border-red-300 bg-red-50/50 @enderror">
                            <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none">
                                <span id="badge_volumen" class="text-xs font-semibold text-slate-400 uppercase">kg</span>
                            </div>
                        </div>
                        <p class="text-[11px] text-slate-400 mt-1">Cargado automáticamente según la ficha técnica del catálogo.</p>
                        @error('volumen_unitario')<p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>@enderror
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

    {{-- ─── MOTOR JAVASCRIPT REACTIVO PARA LA PLANTA ─────────────────────── --}}
    <script>
        document.getElementById('raw_material_id').addEventListener('change', function () {
            const selectedOption = this.options[this.selectedIndex];
            const badgeContainer = document.getElementById('type_badge_container');
            const typeText = document.getElementById('text_type_material');

            if (!selectedOption || selectedOption.value === "") {
                document.getElementById('volumen_unitario').value = "";
                document.getElementById('badge_cantidad').textContent = "uds";
                document.getElementById('badge_volumen').textContent = "uds";
                document.getElementById('label_cantidad').innerHTML = 'Cantidad de Envases <span class="text-red-400">*</span>';
                document.getElementById('label_volumen').innerHTML = 'Contenido Unitario <span class="text-red-400">*</span>';
                
                badgeContainer.classList.add('hidden');
                return;
            }

            // Extraer metadata técnica (incluyendo la clasificación dinámica)
            const unitType = selectedOption.getAttribute('data-unit');
            const defaultVolumen = selectedOption.getAttribute('data-volumen');
            const materialType = selectedOption.getAttribute('data-type');

            // Inyectar el volumen e información de tipo
            document.getElementById('volumen_unitario').value = defaultVolumen;
            typeText.textContent = materialType;
            badgeContainer.classList.remove('hidden');

            // Configurar dinámicamente las etiquetas de texto según el sistema métrico
            const labelCantidad = document.getElementById('label_cantidad');
            const labelVolumen = document.getElementById('label_volumen');
            const badgeCantidad = document.getElementById('badge_cantidad');
            const badgeVolumen = document.getElementById('badge_volumen');

            if (unitType === 'kg') {
                labelCantidad.innerHTML = 'Cantidad de Bultos <span class="text-red-400">*</span>';
                labelVolumen.innerHTML = 'Peso por Bulto <span class="text-red-400">*</span>';
                badgeCantidad.textContent = 'blt';
                badgeVolumen.textContent = 'kg';
            } else if (unitType === 'l') {
                labelCantidad.innerHTML = 'Cantidad de Canecas/Tambores <span class="text-red-400">*</span>';
                labelVolumen.innerHTML = 'Contenido por Caneca <span class="text-red-400">*</span>';
                badgeCantidad.textContent = 'cnc';
                badgeVolumen.textContent = 'l';
            } else if (unitType === 'ml') {
                labelCantidad.innerHTML = 'Cantidad de Envases <span class="text-red-400">*</span>';
                labelVolumen.innerHTML = 'Contenido por Envase <span class="text-red-400">*</span>';
                badgeCantidad.textContent = 'env';
                badgeVolumen.textContent = 'ml';
            }
        });

        document.getElementById('raw_material_id').dispatchEvent(new Event('change'));
    </script>

@endsection