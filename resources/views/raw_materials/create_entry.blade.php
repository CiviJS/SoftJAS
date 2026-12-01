@extends('layouts.app')

@section('title', 'Registrar Ingreso de Materia Prima')
@section('header', 'Operaciones de Almacén')

@section('content')
@php
    // Metadatos por material para la vista previa del ingreso (no se envían al servidor)
    $catalog = $materials->mapWithKeys(fn ($m) => [$m->id => [
        'unit' => $m->unit_type,
        'volumen' => (float) $m->volumen_unitario,
        'type' => $m->typeMaterial->name ?? 'Sin clasificar',
        'unidades' => $m->unidades,
        'stock' => (float) $m->stock_total,
    ]]);
@endphp

<div class="mx-auto max-w-2xl"
    x-data="{
        catalog: @js($catalog),
        materialId: @js((string) old('raw_material_id', request('material', ''))),
        get material() { return this.catalog[this.materialId] ?? null },
        get unitLabel() { return this.material ? ({ kg: 'kg', l: 'L', ml: 'ml' })[this.material.unit] : '' },
        get physical() { return this.material ? ({ kg: 'bultos', l: 'canecas', ml: 'envases' })[this.material.unit] : 'unidades' },
    }">

    <x-page-header title="Registrar ingreso de materia prima"
        subtitle="Aumenta las existencias en bodega y deja el movimiento en el kardex.">
        <x-back-link :href="route('raw-materials.index')" />
    </x-page-header>

    @if($materials->isEmpty())
        <div class="empty-state">
            <p class="text-base font-semibold text-slate-900">No hay materiales en el catálogo</p>
            <p class="text-sm text-slate-600">Para registrar un ingreso primero crea la ficha del material.</p>
            <a href="{{ route('raw-materials.create') }}" class="btn btn-primary mt-2">Crear material</a>
        </div>
    @else
    <form action="{{ route('raw-materials.store-entry') }}" method="POST" class="panel">
        @csrf
        <div class="panel-header">
            <h3 class="panel-title flex items-center gap-2">
                @include('inventory_movements.partials.type-icon', ['type' => 'entrada_mp', 'size' => 'sm'])
                Recepción de carga
            </h3>
        </div>

        <div class="panel-body">
            <div>
                <label for="raw_material_id" class="field-label">Material que ingresa <span class="field-required" aria-hidden="true">*</span></label>
                <select name="raw_material_id" id="raw_material_id" required x-model="materialId" class="field-input"
                    @error('raw_material_id') aria-invalid="true" aria-describedby="raw_material_id-error" @enderror>
                    <option value="">Elige un material del catálogo</option>
                    @foreach($materials as $material)
                        <option value="{{ $material->id }}" @selected(old('raw_material_id') == $material->id)>
                            {{ $material->name }}{{ $material->brand ? ' · ' . $material->brand : '' }}
                        </option>
                    @endforeach
                </select>
                <x-field-error name="raw_material_id" />

                <p x-cloak x-show="material" class="field-hint">
                    <span x-text="material?.type"></span> ·
                    <span x-text="(material?.volumen ?? '') + ' ' + unitLabel + ' por unidad'"></span> ·
                    en bodega: <span class="tabular" x-text="material?.unidades"></span> <span x-text="physical"></span>
                </p>
            </div>

            @include('raw_materials.partials.quantity-mode', [
                'direction' => 'in',
                'question' => '¿Cómo viene la carga?',
                'bagsLabel' => 'Cantidad recibida',
                'netLabel' => 'Cantidad total recibida',
                'netHint' => 'El peso o volumen exacto de la remisión o factura.',
                'byWeightHelp' => 'La remisión dice el total (ej. 5 toneladas), no los bultos.',
                'totalLabel' => 'Total neto que ingresa',
            ])

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div>
                    <label for="destination_or_source" class="field-label">Origen / proveedor <span class="field-required" aria-hidden="true">*</span></label>
                    <input type="text" name="destination_or_source" id="destination_or_source" required maxlength="255"
                        value="{{ old('destination_or_source') }}" placeholder="Ej: Esenttia, lote 2231" class="field-input"
                        @error('destination_or_source') aria-invalid="true" aria-describedby="destination_or_source-error" @enderror>
                    <x-field-error name="destination_or_source" />
                </div>

                <div>
                    <label for="movement_date" class="field-label">Fecha de recepción <span class="field-required" aria-hidden="true">*</span></label>
                    <input type="date" name="movement_date" id="movement_date" required max="{{ now()->toDateString() }}"
                        value="{{ old('movement_date', now()->toDateString()) }}" class="field-input font-data"
                        @error('movement_date') aria-invalid="true" aria-describedby="movement_date-error" @enderror>
                    <x-field-error name="movement_date" />
                </div>
            </div>

            <div>
                <label for="notes" class="field-label">Notas <span class="field-optional">Opcional</span></label>
                <textarea name="notes" id="notes" rows="3" maxlength="1000"
                    placeholder="Estado de la carga, número de factura o remisión…" class="field-input resize-y"
                    @error('notes') aria-invalid="true" aria-describedby="notes-error" @enderror>{{ old('notes') }}</textarea>
                <x-field-error name="notes" />
            </div>

            <div class="form-actions">
                <a href="{{ route('raw-materials.index') }}" class="btn btn-ghost">Cancelar</a>
                <button type="submit" class="btn btn-primary">Procesar ingreso</button>
            </div>
        </div>
    </form>
    @endif
</div>
@endsection
