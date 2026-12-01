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
        mode: @js(old('mode', 'bultos')),
        quantity: @js(old('quantity', '')),
        net: @js(old('net_quantity', '')),
        netUnit: @js(old('net_unit', 'base')),
        get material() { return this.catalog[this.materialId] ?? null },
        get unitLabel() { return this.material ? ({ kg: 'kg', l: 'L', ml: 'ml' })[this.material.unit] : '' },
        get physical() { return this.material ? ({ kg: 'bultos', l: 'canecas', ml: 'envases' })[this.material.unit] : 'unidades' },
        fmt(n) { return n.toLocaleString('es-CO', { maximumFractionDigits: 2 }) },
        get netBase() {
            if (!this.material) return 0;
            if (this.mode === 'peso') {
                const n = parseFloat(this.net);
                return n > 0 ? (this.netUnit === 't' && this.material.unit === 'kg' ? n * 1000 : n) : 0;
            }
            const q = parseInt(this.quantity, 10);
            return q > 0 ? q * this.material.volumen : 0;
        },
        get bags() {
            const q = parseInt(this.quantity, 10);
            if (this.mode !== 'peso' || q > 0) return q > 0 ? q : 0;
            return this.material?.volumen ? Math.round(this.netBase / this.material.volumen) : 0;
        },
        get bagsEstimated() { return this.mode === 'peso' && !(parseInt(this.quantity, 10) > 0) },
        get total() { return this.netBase > 0 ? this.fmt(this.netBase) : null },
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

            {{-- Cómo viene declarada la carga: por bultos o por peso total (ej. "5 toneladas") --}}
            <fieldset>
                <legend class="field-label">¿Cómo viene la carga? <span class="field-required" aria-hidden="true">*</span></legend>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <label class="relative">
                        <input type="radio" name="mode" value="bultos" x-model="mode" class="peer sr-only" @checked(old('mode', 'bultos') === 'bultos')>
                        <span class="choice items-start text-left peer-checked:border-brand-500 peer-checked:bg-brand-50 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-brand-500">
                            <span>Por <span x-text="physical">bultos</span></span>
                            <span class="text-xs font-normal text-slate-600">Sabes cuántos llegaron. El total se calcula solo.</span>
                        </span>
                    </label>
                    <label class="relative">
                        <input type="radio" name="mode" value="peso" x-model="mode" class="peer sr-only" @checked(old('mode') === 'peso')>
                        <span class="choice items-start text-left peer-checked:border-brand-500 peer-checked:bg-brand-50 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-brand-500">
                            <span>Por peso o volumen total</span>
                            <span class="text-xs font-normal text-slate-600">La remisión dice el total (ej. 5 toneladas), no los bultos.</span>
                        </span>
                    </label>
                </div>
                <x-field-error name="mode" />
            </fieldset>

            {{-- Por peso: cantidad exacta que queda en el kardex. Los campos ocultos van deshabilitados y no se envían. --}}
            <div x-cloak x-show="mode === 'peso'" class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div>
                    <label for="net_quantity" class="field-label">Cantidad total recibida <span class="field-required" aria-hidden="true">*</span></label>
                    <div class="flex gap-2">
                        <input type="number" name="net_quantity" id="net_quantity" min="0.01" step="0.01" inputmode="decimal"
                            x-model="net" :required="mode === 'peso'" :disabled="mode !== 'peso'"
                            value="{{ old('net_quantity') }}" placeholder="5000" class="field-input font-data"
                            aria-describedby="net_quantity-hint @error('net_quantity') net_quantity-error @enderror"
                            @error('net_quantity') aria-invalid="true" @enderror>
                        <select name="net_unit" x-model="netUnit" :disabled="mode !== 'peso'" aria-label="Unidad de la cantidad total"
                            class="field-input w-auto shrink-0">
                            <option value="base" x-text="unitLabel || 'kg'">kg</option>
                            <option value="t" :disabled="material && material.unit !== 'kg'">t (toneladas)</option>
                        </select>
                    </div>
                    <p id="net_quantity-hint" class="field-hint">El peso o volumen exacto de la remisión o factura.</p>
                    <x-field-error name="net_quantity" />
                    <x-field-error name="net_unit" />
                </div>

                <div>
                    <label for="quantity_peso" class="field-label"><span x-text="physical">Bultos</span> que llegaron <span class="field-optional">Opcional</span></label>
                    <input type="number" name="quantity" id="quantity_peso" min="1" step="1" inputmode="numeric"
                        x-model="quantity" :disabled="mode !== 'peso'" class="field-input font-data"
                        aria-describedby="quantity_peso-hint">
                    <p id="quantity_peso-hint" class="field-hint">Si no lo sabes, se estima con el contenido por envase.</p>
                </div>
            </div>

            {{-- Por bultos --}}
            <div x-show="mode !== 'peso'">
                <label for="quantity" class="field-label">
                    Cantidad recibida (<span x-text="physical">unidades</span>) <span class="field-required" aria-hidden="true">*</span>
                </label>
                <div class="relative sm:max-w-60">
                    <input type="number" name="quantity" id="quantity" min="1" step="1" inputmode="numeric"
                        x-model="quantity" :required="mode !== 'peso'" :disabled="mode === 'peso'"
                        value="{{ old('quantity') }}" placeholder="10" class="field-input pr-20 font-data"
                        @error('quantity') aria-invalid="true" aria-describedby="quantity-error" @enderror>
                    <span class="field-suffix" x-text="physical">uds</span>
                </div>
                <x-field-error name="quantity" />
            </div>

            {{-- Vista previa del total neto (mismo cálculo que el servidor: bultos × contenido, o el peso exacto; t × 1000) --}}
            <div x-cloak x-show="total" aria-live="polite"
                class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1 rounded-lg border border-brand-200 bg-brand-50 px-4 py-3 text-sm">
                <span class="text-brand-800">Total neto que ingresa</span>
                <span class="text-right">
                    <span class="font-semibold text-brand-800 tabular" x-text="total + ' ' + unitLabel"></span>
                    <span class="block text-xs text-brand-700 tabular" x-show="mode === 'peso' && bags > 0"
                        x-text="(bagsEstimated ? '≈ ' : '') + fmt(bags) + ' ' + physical + (bagsEstimated ? ' de ' + fmt(material?.volumen ?? 0) + ' ' + unitLabel : '')"></span>
                </span>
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
