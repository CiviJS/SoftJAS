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
</div>
