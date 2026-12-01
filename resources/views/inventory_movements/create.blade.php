@extends('layouts.app')

@section('title', 'Registrar Movimiento')
@section('header', 'Operaciones de Inventario')

@section('content')
@php
    $types = [
        'salida_mp' => ['Consumo de materia prima', 'Sale de bodega hacia producción', 'Destino (turno / máquina)', 'Ej: Turno noche, Extrusora 3'],
        'entrada_pt' => ['Producción terminada', 'Entra producto a la bodega de despacho', 'Origen (línea / turno)', 'Ej: Línea 2, turno día'],
        'salida_pt' => ['Despacho a cliente', 'Sale producto terminado de la bodega', 'Destino (cliente)', 'Ej: Cliente Armenia'],
    ];
    // Prellenado desde los accesos rápidos (?tipo=…&producto=…|material=…)
    $requestedType = array_key_exists(request('tipo'), $types) ? request('tipo') : null;
    $oldType = old('type', $requestedType);
    $selectedId = old('id', request('producto', request('material')));
    $catalog = $materials->mapWithKeys(fn ($m) => [$m->id => [
        'unit' => $m->unit_type,
        'volumen' => (float) $m->volumen_unitario,
        'unidades' => $m->unidades,
        'stock' => (float) $m->stock_total,
    ]]);
@endphp

<div class="mx-auto max-w-2xl" x-data="{
        type: @js($oldType ?? ''),
        labels: @js(collect($types)->map(fn ($t) => [$t[2], $t[3]])),
        catalog: @js($catalog),
        materialId: @js($oldType === 'salida_mp' ? (string) $selectedId : ''),
        get material() { return this.type === 'salida_mp' ? (this.catalog[this.materialId] ?? null) : null },
    }">

    <x-page-header title="Registrar movimiento"
        subtitle="Actualiza el stock de inmediato y queda en el kardex. Para ingresos o desechos de materia prima usa sus formularios propios.">
        <x-back-link :href="route('inventory.movements.index')" />
    </x-page-header>

    <form action="{{ route('inventory.movements.store') }}" method="POST" class="space-y-5">
        @csrf

        <fieldset class="panel p-5 sm:p-6">
            <legend class="sr-only">Tipo de operación</legend>
            <p class="field-label" aria-hidden="true">Tipo de operación <span class="field-required">*</span></p>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                @foreach($types as $value => [$label, $help])
                    <label class="relative">
                        <input type="radio" name="type" value="{{ $value }}" x-model="type" required class="peer sr-only" @checked($oldType === $value)>
                        <span class="choice items-start text-left peer-checked:border-brand-500 peer-checked:bg-brand-50 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-brand-500">
                            @include('inventory_movements.partials.type-icon', ['type' => $value, 'size' => 'sm'])
                            <span>{{ $label }}</span>
                            <span class="text-xs font-normal text-slate-600">{{ $help }}</span>
                        </span>
                    </label>
                @endforeach
            </div>
            <x-field-error name="type" />
        </fieldset>

        <div class="panel" x-cloak x-show="type">
            <div class="panel-body">
                {{-- Solo uno de los dos selects está habilitado (los deshabilitados no se envían) --}}
                <div x-show="type === 'salida_mp'">
                    <label for="raw_material_id" class="field-label">Materia prima <span class="field-required" aria-hidden="true">*</span></label>
                    <select name="id" id="raw_material_id" class="field-input" x-model="materialId" :disabled="type !== 'salida_mp'" :required="type === 'salida_mp'"
                        @error('id') aria-invalid="true" aria-describedby="id-error" @enderror>
                        <option value="">Elige el material</option>
                        @foreach($materials as $m)
                            <option value="{{ $m->id }}" @selected($oldType === 'salida_mp' && $selectedId == $m->id)>
                                {{ $m->name }} — {{ $m->unidades }} uds · {{ rtrim(rtrim(number_format($m->stock_total, 2, ',', '.'), '0'), ',') }} {{ ['kg' => 'kg', 'l' => 'L', 'ml' => 'ml'][$m->unit_type] ?? '' }} disponibles
                            </option>
                        @endforeach
                    </select>
                </div>

                <div x-show="type === 'entrada_pt' || type === 'salida_pt'">
                    <label for="product_id" class="field-label">Producto terminado <span class="field-required" aria-hidden="true">*</span></label>
                    <select name="id" id="product_id" class="field-input" :disabled="type === 'salida_mp'" :required="type !== 'salida_mp'"
                        @error('id') aria-invalid="true" aria-describedby="id-error" @enderror>
                        <option value="">Elige el producto</option>
                        @foreach($products as $p)
                            <option value="{{ $p->id }}" @selected($oldType !== 'salida_mp' && $selectedId == $p->id)>
                                {{ $p->name }} ({{ $p->specification }}) — {{ $p->stock_bultos }} bultos
                            </option>
                        @endforeach
                    </select>
                </div>
                <x-field-error name="id" />

                {{-- Consumo de materia prima: por bultos o por peso (ej. "se cargaron 350 kg a la tolva") --}}
                <template x-if="type === 'salida_mp'">
                    @include('raw_materials.partials.quantity-mode', [
                        'direction' => 'out',
                        'question' => '¿Cómo mides lo que sale?',
                        'bagsLabel' => 'Cantidad que sale',
                        'netLabel' => 'Cantidad total que sale',
                        'netHint' => 'Ej: 350 kg pesados para la tolva de la extrusora.',
                        'byWeightHelp' => 'Pesaste lo que sale o se usó parte de un bulto.',
                        'totalLabel' => 'Total neto que sale',
                    ])
                </template>

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div x-show="type !== 'salida_mp'">
                        <label for="quantity_pt" class="field-label">Cantidad (bultos) <span class="field-required" aria-hidden="true">*</span></label>
                        <input type="number" name="quantity" id="quantity_pt" min="1" step="1" inputmode="numeric"
                            :required="type !== 'salida_mp'" :disabled="type === 'salida_mp'"
                            value="{{ old('type') !== 'salida_mp' ? old('quantity') : '' }}" placeholder="0" class="field-input font-data"
                            @error('quantity') aria-invalid="true" aria-describedby="quantity-error" @enderror>
                        @if(old('type') !== 'salida_mp')
                            <x-field-error name="quantity" />
                        @endif
                    </div>

                    <div>
                        <label for="movement_date" class="field-label">Fecha <span class="field-required" aria-hidden="true">*</span></label>
                        <input type="date" name="movement_date" id="movement_date" required max="{{ now()->toDateString() }}"
                            value="{{ old('movement_date', now()->toDateString()) }}" class="field-input font-data"
                            @error('movement_date') aria-invalid="true" aria-describedby="movement_date-error" @enderror>
                        <x-field-error name="movement_date" />
                    </div>
                </div>

                <div>
                    <label for="destination_or_source" class="field-label">
                        <span x-text="labels[type]?.[0] ?? 'Origen / destino'">Origen / destino</span> <span class="field-required" aria-hidden="true">*</span>
                    </label>
                    <input type="text" name="destination_or_source" id="destination_or_source" required maxlength="255"
                        value="{{ old('destination_or_source') }}" :placeholder="labels[type]?.[1] ?? ''" class="field-input"
                        @error('destination_or_source') aria-invalid="true" aria-describedby="destination_or_source-error" @enderror>
                    <x-field-error name="destination_or_source" />
                </div>

                <div>
                    <label for="notes" class="field-label">Notas <span class="field-optional">Opcional</span></label>
                    <input type="text" name="notes" id="notes" maxlength="1000" value="{{ old('notes') }}" placeholder="Ej: Lote #12345" class="field-input"
                        @error('notes') aria-invalid="true" aria-describedby="notes-error" @enderror>
                    <x-field-error name="notes" />
                </div>

                <div class="form-actions">
                    <a href="{{ route('inventory.movements.index') }}" class="btn btn-ghost">Cancelar</a>
                    <button type="submit" class="btn btn-primary">Guardar movimiento</button>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection
