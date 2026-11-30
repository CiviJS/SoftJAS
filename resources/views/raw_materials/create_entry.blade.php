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
    ]]);
@endphp

<div class="mx-auto max-w-2xl"
    x-data="{
        catalog: @js($catalog),
        materialId: @js((string) old('raw_material_id', request('material', ''))),
        quantity: @js(old('quantity', '')),
        get material() { return this.catalog[this.materialId] ?? null },
        get unitLabel() { return this.material ? ({ kg: 'kg', l: 'L', ml: 'ml' })[this.material.unit] : '' },
        get physical() { return this.material ? ({ kg: 'bultos', l: 'canecas', ml: 'envases' })[this.material.unit] : 'unidades' },
        get total() {
            const q = parseInt(this.quantity, 10);
            return this.material && q > 0 ? (q * this.material.volumen).toLocaleString('es-CO', { maximumFractionDigits: 2 }) : null;
        },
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

            <div>
                <label for="quantity" class="field-label">
                    Cantidad recibida (<span x-text="physical">unidades</span>) <span class="field-required" aria-hidden="true">*</span>
                </label>
                <div class="relative sm:max-w-60">
                    <input type="number" name="quantity" id="quantity" required min="1" step="1" inputmode="numeric"
                        x-model="quantity" value="{{ old('quantity') }}" placeholder="10" class="field-input pr-20 font-data"
                        @error('quantity') aria-invalid="true" aria-describedby="quantity-error" @enderror>
                    <span class="field-suffix" x-text="physical">uds</span>
                </div>
                <x-field-error name="quantity" />
            </div>

            {{-- Vista previa del total neto (cálculo idéntico al del servidor: cantidad × contenido) --}}
            <div x-cloak x-show="total" aria-live="polite"
                class="flex items-center justify-between gap-3 rounded-lg border border-brand-200 bg-brand-50 px-4 py-3 text-sm">
                <span class="text-brand-800">Total neto que ingresa</span>
                <span class="font-semibold text-brand-800 tabular" x-text="total + ' ' + unitLabel"></span>
            </div>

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
