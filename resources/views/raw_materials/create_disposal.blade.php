@extends('layouts.app')

@section('title', 'Desechar Materia Prima')
@section('header', 'Operaciones de Almacén')

@section('content')
@php
    $catalog = $materials->mapWithKeys(fn ($m) => [$m->id => [
        'unit' => $m->unit_type,
        'volumen' => (float) $m->volumen_unitario,
        'unidades' => $m->unidades,
        'stock' => (float) $m->stock_total,
    ]]);
    $reasonHints = [
        'danado' => 'Ej: 2 bultos rotos al descargar, la resina se regó y se contaminó con polvo.',
        'vencido' => 'Ej: Lote 2231 vencido el 15/11, ya no cumple la ficha técnica.',
        'contaminado' => 'Ej: Caneca abierta con agua dentro, el aceite quedó turbio.',
        'fuera_especificacion' => 'Ej: El pigmento no da el tono requerido según prueba de laboratorio.',
        'derrame' => 'Ej: Se volcó una caneca durante el traslado a la extrusora 4.',
        'otro' => 'Describe con detalle qué pasó con el material.',
    ];
@endphp

<div class="mx-auto max-w-2xl"
    x-data="{
        catalog: @js($catalog),
        hints: @js($reasonHints),
        materialId: @js((string) old('raw_material_id', request('material', ''))),
        reason: @js(old('reason', '')),
        get material() { return this.catalog[this.materialId] ?? null },
        get unitLabel() { return this.material ? ({ kg: 'kg', l: 'L', ml: 'ml' })[this.material.unit] : '' },
    }">

    <x-page-header title="Desechar materia prima"
        subtitle="Saca del inventario el material dañado, vencido o perdido. El motivo y el detalle quedan en el kardex.">
        <x-back-link :href="route('raw-materials.index')" />
    </x-page-header>

    @if($materials->isEmpty())
        <div class="empty-state">
            <p class="text-base font-semibold text-slate-900">No hay materiales con existencias</p>
            <p class="text-sm text-slate-600">Solo se puede desechar material que esté en bodega.</p>
        </div>
    @else
    <form action="{{ route('raw-materials.store-disposal') }}" method="POST" class="panel">
        @csrf
        <div class="panel-header">
            <h3 class="panel-title flex items-center gap-2">
                @include('inventory_movements.partials.type-icon', ['type' => 'desecho_mp', 'size' => 'sm'])
                Registro de desecho
            </h3>
        </div>

        <div class="panel-body">
            <div>
                <label for="raw_material_id" class="field-label">Material <span class="field-required" aria-hidden="true">*</span></label>
                <select name="raw_material_id" id="raw_material_id" required x-model="materialId" class="field-input"
                    @error('raw_material_id') aria-invalid="true" aria-describedby="raw_material_id-error" @enderror>
                    <option value="">Elige el material</option>
                    @foreach($materials as $material)
                        <option value="{{ $material->id }}" @selected(old('raw_material_id', request('material')) == $material->id)>
                            {{ $material->name }} — {{ $material->unidades }} uds · {{ rtrim(rtrim(number_format($material->stock_total, 2, ',', '.'), '0'), ',') }} {{ ['kg' => 'kg', 'l' => 'L', 'ml' => 'ml'][$material->unit_type] ?? '' }} en bodega
                        </option>
                    @endforeach
                </select>
                <x-field-error name="raw_material_id" />
            </div>

            @include('raw_materials.partials.quantity-mode', [
                'direction' => 'out',
                'question' => '¿Cómo mides lo que se desecha?',
                'bagsLabel' => 'Cantidad a desechar',
                'netLabel' => 'Cantidad total a desechar',
                'netHint' => 'Ej: se regaron 12 kg de un bulto abierto.',
                'byWeightHelp' => 'Se perdió una parte de un bulto o lo pesaste.',
                'totalLabel' => 'Se descuentan',
            ])

            <div class="sm:max-w-60">
                <label for="movement_date" class="field-label">Fecha <span class="field-required" aria-hidden="true">*</span></label>
                <input type="date" name="movement_date" id="movement_date" required max="{{ now()->toDateString() }}"
                    value="{{ old('movement_date', now()->toDateString()) }}" class="field-input font-data"
                    @error('movement_date') aria-invalid="true" aria-describedby="movement_date-error" @enderror>
                <x-field-error name="movement_date" />
            </div>

            <fieldset>
                <legend class="field-label">Motivo <span class="field-required" aria-hidden="true">*</span></legend>
                <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                    @foreach($reasons as $value => $label)
                        <label class="relative">
                            <input type="radio" name="reason" value="{{ $value }}" x-model="reason" required class="peer sr-only" @checked(old('reason') === $value)>
                            <span class="choice py-2.5 text-sm peer-checked:border-danger-500 peer-checked:bg-danger-50 peer-checked:text-danger-800 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-brand-500">{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
                <x-field-error name="reason" />
            </fieldset>

            <div>
                <label for="notes" class="field-label">¿Qué pasó? <span class="field-required" aria-hidden="true">*</span></label>
                <textarea name="notes" id="notes" rows="3" required minlength="5" maxlength="1000" class="field-input resize-y"
                    :placeholder="hints[reason] ?? 'Describe qué le pasó al material.'"
                    @error('notes') aria-invalid="true" aria-describedby="notes-error" @enderror>{{ old('notes') }}</textarea>
                <x-field-error name="notes" />
            </div>

            <div class="form-actions">
                <a href="{{ route('raw-materials.index') }}" class="btn btn-ghost">Cancelar</a>
                <button type="submit" class="btn btn-danger" :disabled="tooMuch">
                    <x-icon name="trash" /> Registrar desecho
                </button>
            </div>
        </div>
    </form>
    @endif
</div>
@endsection
