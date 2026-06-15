@extends('layouts.app')

@section('title', 'Registrar Mantenimiento')
@section('header', 'Hojas de Vida - Maquinaria')

@section('content')

{{-- ─── ENCABEZADO DE LA VISTA ────────────────────────────────────────── --}}
<div class="flex items-center justify-between mb-8">
    <div>
        <h2 class="text-xl font-semibold text-slate-800">Reportar Actividad Técnica</h2>
        <p class="text-sm text-slate-500 mt-0.5">Documenta el trabajo ejecutado en los equipos para alimentar su expediente histórico.</p>
    </div>
    <a href="{{ route('maintenances.index') }}"
       class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium text-slate-600 bg-white border border-slate-200 rounded-lg hover:bg-slate-50 hover:border-slate-300 transition-all">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
        </svg>
        Volver
    </a>
</div>

<form action="{{ route('maintenances.store') }}" method="POST" class="space-y-5">
    @csrf

    {{-- ─── PASO 1: SELECCIÓN DE EQUIPO ───────────────────────────────── --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="flex items-center gap-3 px-6 py-4 border-b border-slate-100 bg-slate-50/70">
            <div class="w-6 h-6 rounded-md bg-indigo-100 flex items-center justify-center">
                <svg class="w-3.5 h-3.5 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
            </div>
            <h3 class="text-sm font-semibold text-slate-700">Equipo a Intervenir</h3>
        </div>
        <div class="p-6">
            <label for="machine_id" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                Seleccionar Máquina Objeto de Soporte <span class="text-red-400 normal-case font-normal">*</span>
            </label>
            <select name="machine_id" id="machine_id" required
                    class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 font-medium uppercase focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 transition-all @error('machine_id') border-red-300 bg-red-50/50 @enderror">
                <option value="" class="normal-case font-normal text-slate-400">— Busque el equipo —</option>
                @foreach($machines as $machine)
                    <option value="{{ $machine->id }}" {{ old('machine_id') == $machine->id ? 'selected' : '' }}>
                        {{ $machine->name }} ({{ $machine->model ?? 'S/M' }})
                    </option>
                @endforeach
            </select>
            @error('machine_id')<p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>@enderror
        </div>
    </div>

    {{-- ─── PASO 2: CLASIFICACIÓN Y CONTROL ───────────────────────────── --}}
{{-- ─── PASO 2: CLASIFICACIÓN Y CONTROL ───────────────────────────── --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="flex items-center gap-3 px-6 py-4 border-b border-slate-100 bg-slate-50/70">
            <div class="w-6 h-6 rounded-md bg-slate-200 flex items-center justify-center">
                <svg class="w-3.5 h-3.5 text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                </svg>
            </div>
            <h3 class="text-sm font-semibold text-slate-700">Clasificación y Programación</h3>
        </div>
        
        <div class="p-6 space-y-6">
            {{-- Primera fila: Fecha y Tipo --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                {{-- Fecha de Intervención --}}
                <div>
                    <label for="maintenance_date" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                        Fecha de Intervención <span class="text-red-400 normal-case font-normal">*</span>
                    </label>
                    <input type="date" name="maintenance_date" id="maintenance_date" required 
                           value="{{ old('maintenance_date', now()->format('Y-m-d')) }}"
                           class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 font-data focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 transition-all @error('maintenance_date') border-red-300 @enderror">
                    @error('maintenance_date')<p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>@enderror
                </div>

                {{-- Tipo de Tarea --}}
                <div>
                    <label for="type" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                        Tipo de Tarea <span class="text-red-400 normal-case font-normal">*</span>
                    </label>
                    <select name="type" id="type" required onchange="updateLabelsAndPlaceholders()"
                            class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 font-medium focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 transition-all @error('type') border-red-300 @enderror">
                        <option value="">— Clasifique la tarea —</option>
                        <option value="Preventivo" {{ old('type') === 'Preventivo' ? 'selected' : '' }}>Rutina Preventiva</option>
                        <option value="Correctivo" {{ old('type') === 'Correctivo' ? 'selected' : '' }}>Reparación Correctiva</option>
                        <option value="Calibracion" {{ old('type') === 'Calibracion' ? 'selected' : '' }}>Ajuste / Calibración</option>
                        <option value="Otro" {{ old('type') === 'Otro' ? 'selected' : '' }}>Otro</option>
                    </select>
                    @error('type')<p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>@enderror
                </div>
            </div>

            <hr class="border-slate-100">

            {{-- Segunda fila: Interruptor Cambio de Aceite --}}
            <div>
                <span class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-2">
                    ¿Se realizó cambio de aceite? <span class="text-red-400 normal-case font-normal">*</span>
                </span>
                
                <div class="grid grid-cols-2 gap-3 max-w-xs">
                    {{-- Opción: SÍ --}}
                    <label class="relative cursor-pointer">
                        <input type="radio" name="cambio_de_aceite" value="1" class="peer sr-only" onchange="toggleOilFields()"
                            {{ old('cambio_de_aceite', '0') == '1' ? 'checked' : '' }}>
                        <div class="flex flex-col items-center gap-2 p-3.5 rounded-xl border-2 border-slate-200
                                    peer-checked:border-emerald-500 peer-checked:bg-emerald-50/50
                                    hover:border-slate-300 transition-all text-center">
                            <span class="w-2.5 h-2.5 rounded-full bg-emerald-400"></span>
                            <span class="text-xs font-bold text-slate-700">Sí</span>
                        </div>
                    </label>

                    {{-- Opción: NO --}}
                    <label class="relative cursor-pointer">
                        <input type="radio" name="cambio_de_aceite" value="0" class="peer sr-only" onchange="toggleOilFields()"
                            {{ old('cambio_de_aceite', '0') == '0' ? 'checked' : '' }}>
                        <div class="flex flex-col items-center gap-2 p-3.5 rounded-xl border-2 border-slate-200
                                    peer-checked:border-slate-400 peer-checked:bg-slate-50
                                    hover:border-slate-300 transition-all text-center">
                            <span class="w-2.5 h-2.5 rounded-full bg-slate-400"></span>
                            <span class="text-xs font-bold text-slate-700">No</span>
                        </div>
                    </label>
                </div>
                @error('cambio_de_aceite')<p class="mt-2 text-xs text-rose-500">{{ $message }}</p>@enderror
            </div>

            {{-- 🚨 SECCIÓN DINÁMICA: SE ACTIVA SI SE SELECCIONA "SÍ" ─── --}}
            <div id="section_oil_consumables" class="hidden p-5 rounded-2xl bg-slate-50 border border-slate-200/60 grid grid-cols-1 sm:grid-cols-2 gap-5 transition-all">
                {{-- Selección de Aceite (RawMaterial) --}}
                <div>
                    <label for="raw_material_id" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                        Aceite / Lubricante Utilizado <span class="text-red-400 normal-case font-normal">*</span>
                    </label>
                    <select name="raw_material_id" id="raw_material_id"
                            class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 font-medium focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 transition-all @error('raw_material_id') border-red-300 @enderror">
                        <option value="">— Seleccione el lubricante del inventario —</option>
                        @foreach($oils as $oil) {{-- Recuerda pasar la variable filtrada desde el controlador --}}
                            <option value="{{ $oil->id }}" {{ old('raw_material_id') == $oil->id ? 'selected' : '' }}>
                                {{ $oil->name }} (Disponibles: {{ $oil->unidades }} {{ $oil->unit_type ?? 'U' }})
                            </option>
                        @endforeach
                    </select>
                    @error('raw_material_id')<p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>@enderror
                </div>

                {{-- Cantidad de Canecas / Unidades --}}
                <div>
                    <label for="unidades_aceite" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                        Cantidad de Unidades Gastadas <span class="text-red-400 normal-case font-normal">*</span>
                    </label>
                    <input type="number" name="unidades_aceite" id="unidades_aceite" min="1"
                           value="{{ old('unidades_aceite', 1) }}"
                           placeholder="Ej: 1"
                           class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 font-medium focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 transition-all @error('unidades_aceite') border-red-300 @enderror">
                    @error('unidades_aceite')<p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>@enderror
                </div>
            </div>

        </div>
    </div>

    {{-- ─── PASO 3: RESPONSABLE Y DETALLES ───────────────────────────── --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="flex items-center gap-3 px-6 py-4 border-b border-slate-100 bg-slate-50/70">
            <div class="w-6 h-6 rounded-md bg-slate-200 flex items-center justify-center">
                <svg class="w-3.5 h-3.5 text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                </svg>
            </div>
            <h3 class="text-sm font-semibold text-slate-700">Detalle del Soporte Ejecutado</h3>
        </div>
        <div class="p-6 space-y-5">
            {{-- Técnico Responsable --}}
            <div>
                <label for="responsible" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                    Técnico / Ingeniero Responsable
                </label>
                <input type="text" name="responsible" id="responsible" value="{{ old('responsible') }}"
                       placeholder="Ej: Alexander Martinez"
                       class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 transition-all @error('responsible') border-red-300 @enderror">
                @error('responsible')<p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>@enderror
            </div>

            {{-- Descripción Detallada --}}
            <div>
                <label for="description" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                    Descripción Detallada del Trabajo <span class="text-red-400 normal-case font-normal">*</span>
                </label>
                <textarea name="description" id="description" rows="4" required minlength="10"
                          class="w-full px-3.5 py-3 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 transition-all resize-none leading-relaxed @error('description') border-red-300 @enderror">{{ old('description') }}</textarea>
                @error('description')<p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>@enderror
            </div>
        </div>
    </div>

    {{-- ─── ACCIONES DEL FORMULARIO ───────────────────────────────────── --}}
    <div class="flex items-center justify-between pt-2">
        <a href="{{ route('maintenances.index') }}"
           class="px-5 py-2.5 text-sm font-medium text-slate-500 hover:text-slate-700 transition-colors">
            Cancelar
        </a>
        <button type="submit"
                class="inline-flex items-center gap-2 px-6 py-2.5 text-sm font-semibold text-white bg-indigo-600 rounded-xl hover:bg-indigo-700 active:scale-95 transition-all shadow-md shadow-indigo-500/20 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
            </svg>
            Guardar Reporte
        </button>
    </div>

</form>

{{-- ─── LÓGICA REACTIVA DE PLACEHOLDERS (IGUAL AL EJEMPLO) ──────────── --}}
<script>
    function updateLabelsAndPlaceholders() {
        const type = document.getElementById('type').value;
        const descriptionField = document.getElementById('description');

        if (type === 'Preventivo') {
            descriptionField.placeholder = "Ej: Cambio rutinario de aceite hidráulico, limpieza de filtros de aire y lubricación de chumaceras del rodillo tirador...";
        } else if (type === 'Correctivo') {
            descriptionField.placeholder = "Ej: Se detectó rotura en la banda de transmisión principal. Se procedió con el desmontaje, sustitución de la banda desgastada y calibración de tensión...";
        } else if (type === 'Calibracion') {
            descriptionField.placeholder = "Ej: Ajuste de parámetros de temperatura en las mordazas calefactoras y calibración del sensor óptico de centrado de película...";
        } else {
            descriptionField.placeholder = "Describa el fallo encontrado y los componentes sustituidos, modificados o lubricados...";
        }
    }

    // 🚨 NUEVA FUNCIÓN: Muestra u oculta la sección de consumibles de aceite
    function toggleOilFields() {
        const checkedRadio = document.querySelector('input[name="cambio_de_aceite"]:checked');
        const oilSection = document.getElementById('section_oil_consumables');
        const rawMaterialSelect = document.getElementById('raw_material_id');
        const unidadesInput = document.getElementById('unidades_aceite');

        if (checkedRadio && checkedRadio.value === "1") {
            oilSection.classList.remove('hidden');
            rawMaterialSelect.setAttribute('required', 'required');
            unidadesInput.setAttribute('required', 'required');
        } else {
            oilSection.classList.add('hidden');
            rawMaterialSelect.removeAttribute('required');
            unidadesInput.removeAttribute('required');
        }
    }

    // Ejecutar al cargar la página
    document.addEventListener('DOMContentLoaded', () => {
        updateLabelsAndPlaceholders();
        toggleOilFields(); // Ejecutar para verificar si viene de un error de validación (conservar old)
    });
</script>

@endsection