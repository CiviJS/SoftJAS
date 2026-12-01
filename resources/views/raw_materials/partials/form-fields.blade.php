{{--
    Campos compartidos de la ficha técnica de materia prima (crear / editar).
    Variables: $typeMaterials, $material (opcional, null al crear)
--}}
@php
    $material = $material ?? null;
    $physicalUnit = ['kg' => 'bultos', 'l' => 'canecas', 'ml' => 'envases'];
@endphp

<div x-data="{ unit: @js(old('unit_type', $material->unit_type ?? 'kg')) }" class="space-y-5">

    <div>
        <label for="type_material_id" class="field-label">Clasificación <span class="field-required" aria-hidden="true">*</span></label>
        <select name="type_material_id" id="type_material_id" required class="field-input"
            @error('type_material_id') aria-invalid="true" aria-describedby="type_material_id-error" @enderror>
            <option value="">Elige la clasificación</option>
            @foreach($typeMaterials as $type)
                <option value="{{ $type->id }}" @selected(old('type_material_id', $material->type_material_id ?? null) == $type->id)>{{ $type->name }}</option>
            @endforeach
        </select>
        <x-field-error name="type_material_id" />
        @if($typeMaterials->isEmpty())
            <p class="field-hint">No hay clasificaciones. <a href="{{ route('type-materials.index') }}" class="font-medium text-brand-700 underline">Crea una primero</a>.</p>
        @endif
    </div>

    <div>
        <label for="name" class="field-label">Nombre del material <span class="field-required" aria-hidden="true">*</span></label>
        <input type="text" name="name" id="name" required maxlength="255" value="{{ old('name', $material->name ?? '') }}"
            placeholder="Ej: Aceite hidráulico ISO 68" class="field-input"
            @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
        <x-field-error name="name" />
    </div>

    <div>
        <label for="brand" class="field-label">Marca / proveedor <span class="field-optional">Opcional</span></label>
        <input type="text" name="brand" id="brand" maxlength="255" value="{{ old('brand', $material->brand ?? '') }}"
            placeholder="Ej: Mobil, Esenttia" class="field-input"
            @error('brand') aria-invalid="true" aria-describedby="brand-error" @enderror>
        <x-field-error name="brand" />
    </div>

    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <div>
            <label for="unit_type" class="field-label">Unidad de medida <span class="field-required" aria-hidden="true">*</span></label>
            <select name="unit_type" id="unit_type" required x-model="unit" class="field-input"
                @error('unit_type') aria-invalid="true" aria-describedby="unit_type-error" @enderror>
                <option value="kg" @selected(old('unit_type', $material->unit_type ?? 'kg') === 'kg')>Kilogramos (kg) · sólidos, resinas</option>
                <option value="l" @selected(old('unit_type', $material->unit_type ?? null) === 'l')>Litros (L) · aceites, líquidos</option>
                <option value="ml" @selected(old('unit_type', $material->unit_type ?? null) === 'ml')>Mililitros (ml) · aditivos</option>
            </select>
            <x-field-error name="unit_type" />
        </div>

        <div>
            <label for="volumen_unitario" class="field-label">Contenido por envase <span class="field-required" aria-hidden="true">*</span></label>
            <div class="relative">
                <input type="number" name="volumen_unitario" id="volumen_unitario" required min="0.01" step="0.01" inputmode="decimal"
                    value="{{ old('volumen_unitario', $material->volumen_unitario ?? '') }}" placeholder="25" class="field-input pr-12 font-data"
                    aria-describedby="volumen_unitario-hint @error('volumen_unitario') volumen_unitario-error @enderror"
                    @error('volumen_unitario') aria-invalid="true" @enderror>
                <span class="field-suffix" x-text="unit === 'l' ? 'L' : unit">kg</span>
            </div>
            <p id="volumen_unitario-hint" class="field-hint">Cuánto trae cada bulto, caneca o envase.</p>
            <x-field-error name="volumen_unitario" />
        </div>
    </div>

    <div>
        <label for="min_alert_unidades" class="field-label">Alerta de stock mínimo <span class="field-required" aria-hidden="true">*</span></label>
        <div class="relative sm:max-w-60">
            <input type="number" name="min_alert_unidades" id="min_alert_unidades" required min="0" step="1" inputmode="numeric"
                value="{{ old('min_alert_unidades', $material->min_alert_unidades ?? 5) }}" class="field-input pr-20 font-data"
                aria-describedby="min_alert_unidades-hint @error('min_alert_unidades') min_alert_unidades-error @enderror"
                @error('min_alert_unidades') aria-invalid="true" @enderror>
            <span class="field-suffix" x-text="@js($physicalUnit)[unit]">bultos</span>
        </div>
        <p id="min_alert_unidades-hint" class="field-hint">El material se marca como crítico cuando las unidades físicas llegan a este valor.</p>
        <x-field-error name="min_alert_unidades" />
    </div>

    {{-- Solo al crear: cantidad exacta que llega con el material (ej. "5 toneladas" sin saber los bultos).
         Queda en el kardex como un ingreso por peso. --}}
    @if($withInitialStock ?? false)
        @php $hasInitialError = $errors->hasAny(['initial_net', 'initial_unit', 'initial_bags', 'initial_source']); @endphp
        <div x-data="{ open: @js($hasInitialError || filled(old('initial_net'))), initialUnit: @js(old('initial_unit', 'base')) }"
            x-effect="if (unit !== 'kg' && initialUnit === 't') initialUnit = 'base'"
            class="rounded-lg border border-slate-200 bg-slate-50/60">
            <button type="button" @click="open = !open" :aria-expanded="open.toString()" aria-controls="initial-stock"
                class="flex w-full items-center justify-between gap-3 px-4 py-3 text-left">
                <span>
                    <span class="block text-sm font-semibold text-slate-900">¿Llega material ahora? <span class="field-optional">Opcional</span></span>
                    <span class="block text-xs text-slate-600">Registra la cantidad exacta que viene, aunque no sepas cuántos bultos son.</span>
                </span>
                <x-icon name="chevron-down" class="size-4 shrink-0 text-slate-500 transition-transform" ::class="open && 'rotate-180'" />
            </button>

            <div id="initial-stock" x-cloak x-show="open" class="space-y-5 border-t border-slate-200 px-4 py-4">
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div>
                        <label for="initial_net" class="field-label">Cantidad que llega</label>
                        <div class="flex gap-2">
                            <input type="number" name="initial_net" id="initial_net" min="0.01" step="0.01" inputmode="decimal"
                                value="{{ old('initial_net') }}" placeholder="5000" class="field-input font-data"
                                aria-describedby="initial_net-hint @error('initial_net') initial_net-error @enderror"
                                @error('initial_net') aria-invalid="true" @enderror>
                            <select name="initial_unit" x-model="initialUnit" aria-label="Unidad de la cantidad que llega" class="field-input w-auto shrink-0">
                                <option value="base" x-text="unit === 'l' ? 'L' : unit">kg</option>
                                <option value="t" :disabled="unit !== 'kg'">t (toneladas)</option>
                            </select>
                        </div>
                        <p id="initial_net-hint" class="field-hint">Peso o volumen total de la remisión o factura.</p>
                        <x-field-error name="initial_net" />
                        <x-field-error name="initial_unit" />
                    </div>

                    <div>
                        <label for="initial_bags" class="field-label"><span x-text="@js($physicalUnit)[unit]">Bultos</span> que llegan <span class="field-optional">Opcional</span></label>
                        <input type="number" name="initial_bags" id="initial_bags" min="1" step="1" inputmode="numeric"
                            value="{{ old('initial_bags') }}" class="field-input font-data"
                            aria-describedby="initial_bags-hint @error('initial_bags') initial_bags-error @enderror"
                            @error('initial_bags') aria-invalid="true" @enderror>
                        <p id="initial_bags-hint" class="field-hint">Si no lo sabes, se estima con el contenido por envase.</p>
                        <x-field-error name="initial_bags" />
                    </div>
                </div>

                <div>
                    <label for="initial_source" class="field-label">Proveedor / remisión</label>
                    <input type="text" name="initial_source" id="initial_source" maxlength="255" value="{{ old('initial_source') }}"
                        placeholder="Ej: Esenttia, remisión 4471" class="field-input"
                        @error('initial_source') aria-invalid="true" aria-describedby="initial_source-error" @enderror>
                    <x-field-error name="initial_source" />
                </div>
            </div>
        </div>
    @endif
</div>
