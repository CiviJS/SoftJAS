@extends('layouts.app')

@section('title', 'Registrar Mantenimiento')
@section('header', 'Hojas de Vida · Maquinaria')

@section('content')
@php
    $placeholders = [
        'Preventivo' => 'Ej: Cambio rutinario de aceite hidráulico, limpieza de filtros de aire y lubricación de chumaceras…',
        'Correctivo' => 'Ej: Rotura en la banda de transmisión principal. Se desmontó, se sustituyó y se calibró la tensión…',
        'Calibracion' => 'Ej: Ajuste de temperatura en mordazas calefactoras y calibración del sensor óptico de centrado…',
        'Otro' => 'Describe el trabajo realizado y los componentes sustituidos, ajustados o lubricados…',
    ];
@endphp

<div class="mx-auto max-w-3xl"
    x-data="{ type: @js(old('type', '')), oil: @js((string) old('cambio_de_aceite', '0')), placeholders: @js($placeholders) }">

    <x-page-header title="Registrar intervención técnica"
        subtitle="Queda en la hoja de vida del equipo. Si hubo cambio de aceite, el lubricante se descuenta del inventario automáticamente.">
        <x-back-link :href="route('maintenances.index')" />
    </x-page-header>

    <form action="{{ route('maintenances.store') }}" method="POST" class="space-y-5">
        @csrf

        <section class="panel" aria-labelledby="sec-machine">
            <div class="panel-header"><h3 id="sec-machine" class="panel-title">Equipo y tarea</h3></div>
            <div class="panel-body">
                <div>
                    <label for="machine_id" class="field-label">Máquina <span class="field-required" aria-hidden="true">*</span></label>
                    <select name="machine_id" id="machine_id" required class="field-input"
                        @error('machine_id') aria-invalid="true" aria-describedby="machine_id-error" @enderror>
                        <option value="">Elige el equipo</option>
                        @foreach($machines as $machine)
                            <option value="{{ $machine->id }}" @selected(old('machine_id', request('machine')) == $machine->id)>
                                {{ $machine->name }}{{ $machine->model ? ' (' . $machine->model . ')' : '' }}
                            </option>
                        @endforeach
                    </select>
                    <x-field-error name="machine_id" />
                </div>

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div>
                        <label for="maintenance_date" class="field-label">Fecha de intervención <span class="field-required" aria-hidden="true">*</span></label>
                        <input type="date" name="maintenance_date" id="maintenance_date" required max="{{ now()->toDateString() }}"
                            value="{{ old('maintenance_date', now()->toDateString()) }}" class="field-input font-data"
                            @error('maintenance_date') aria-invalid="true" aria-describedby="maintenance_date-error" @enderror>
                        <x-field-error name="maintenance_date" />
                    </div>
                    <div>
                        <label for="type" class="field-label">Tipo de tarea <span class="field-required" aria-hidden="true">*</span></label>
                        <select name="type" id="type" required x-model="type" class="field-input"
                            aria-describedby="type-hint @error('type') type-error @enderror"
                            @error('type') aria-invalid="true" @enderror>
                            <option value="">Elige el tipo</option>
                            <option value="Preventivo" @selected(old('type') === 'Preventivo')>Rutina preventiva</option>
                            <option value="Correctivo" @selected(old('type') === 'Correctivo')>Reparación correctiva</option>
                            <option value="Calibracion" @selected(old('type') === 'Calibracion')>Ajuste / calibración</option>
                            <option value="Otro" @selected(old('type') === 'Otro')>Otro</option>
                        </select>
                        <p id="type-hint" class="field-hint">Preventivo, correctivo y calibración reinician el ciclo y dejan la máquina activa.</p>
                        <x-field-error name="type" />
                    </div>
                </div>
            </div>
        </section>

        <section class="panel" aria-labelledby="sec-oil">
            <div class="panel-header"><h3 id="sec-oil" class="panel-title">Cambio de aceite</h3></div>
            <div class="panel-body">
                <fieldset>
                    <legend class="field-label">¿Se cambió el aceite? <span class="field-required" aria-hidden="true">*</span></legend>
                    <div class="grid max-w-xs grid-cols-2 gap-3">
                        @foreach(['1' => 'Sí', '0' => 'No'] as $value => $label)
                            <label class="relative">
                                <input type="radio" name="cambio_de_aceite" value="{{ $value }}" x-model="oil" class="peer sr-only"
                                    @checked((string) old('cambio_de_aceite', '0') === $value)>
                                <span class="choice peer-checked:border-brand-500 peer-checked:bg-brand-50 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-brand-500">{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                    <x-field-error name="cambio_de_aceite" />
                </fieldset>

                {{-- Los campos deshabilitados no se envían: si no hubo cambio, no viajan --}}
                <div x-cloak x-show="oil === '1'" class="grid grid-cols-1 gap-5 rounded-lg bg-slate-50 p-4 sm:grid-cols-2">
                    @if($oils->isEmpty())
                        <p class="text-sm text-slate-700 sm:col-span-2">
                            No hay lubricantes en el catálogo. Crea una clasificación cuyo nombre empiece por «Lubricantes» y registra el aceite en
                            <a href="{{ route('raw-materials.create') }}" class="font-medium text-brand-700 underline">Materia Prima</a>.
                        </p>
                    @else
                        <div>
                            <label for="raw_material_id" class="field-label">Lubricante utilizado <span class="field-required" aria-hidden="true">*</span></label>
                            <select name="raw_material_id" id="raw_material_id" class="field-input"
                                :disabled="oil !== '1'" :required="oil === '1'"
                                @error('raw_material_id') aria-invalid="true" aria-describedby="raw_material_id-error" @enderror>
                                <option value="">Elige del inventario</option>
                                @foreach($oils as $oilMaterial)
                                    <option value="{{ $oilMaterial->id }}" @selected(old('raw_material_id') == $oilMaterial->id) @disabled($oilMaterial->unidades < 1)>
                                        {{ $oilMaterial->name }} — {{ $oilMaterial->unidades }} {{ $oilMaterial->unidades === 1 ? 'unidad' : 'unidades' }}
                                    </option>
                                @endforeach
                            </select>
                            <x-field-error name="raw_material_id" />
                        </div>
                        <div>
                            <label for="unidades_aceite" class="field-label">Unidades usadas <span class="field-required" aria-hidden="true">*</span></label>
                            <input type="number" name="unidades_aceite" id="unidades_aceite" min="1" step="1" inputmode="numeric"
                                value="{{ old('unidades_aceite', 1) }}" class="field-input font-data"
                                :disabled="oil !== '1'" :required="oil === '1'"
                                @error('unidades_aceite') aria-invalid="true" aria-describedby="unidades_aceite-error" @enderror>
                            <x-field-error name="unidades_aceite" />
                        </div>
                    @endif
                </div>
            </div>
        </section>

        <section class="panel" aria-labelledby="sec-detail">
            <div class="panel-header"><h3 id="sec-detail" class="panel-title">Detalle del trabajo</h3></div>
            <div class="panel-body">
                <div>
                    <label for="responsible" class="field-label">Técnico responsable <span class="field-optional">Si se deja vacío, se registra tu usuario</span></label>
                    <input type="text" name="responsible" id="responsible" maxlength="255" value="{{ old('responsible') }}"
                        placeholder="{{ auth()->user()->name }}" class="field-input" autocomplete="name"
                        @error('responsible') aria-invalid="true" aria-describedby="responsible-error" @enderror>
                    <x-field-error name="responsible" />
                </div>
                <div>
                    <label for="description" class="field-label">Descripción del trabajo <span class="field-required" aria-hidden="true">*</span></label>
                    <textarea name="description" id="description" rows="5" required minlength="10" maxlength="5000"
                        :placeholder="placeholders[type] ?? placeholders['Otro']" class="field-input resize-y"
                        aria-describedby="description-hint @error('description') description-error @enderror"
                        @error('description') aria-invalid="true" @enderror>{{ old('description') }}</textarea>
                    <p id="description-hint" class="field-hint">Mínimo 10 caracteres.</p>
                    <x-field-error name="description" />
                </div>
            </div>
        </section>

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-between">
            <a href="{{ route('maintenances.index') }}" class="btn btn-ghost">Cancelar</a>
            <button type="submit" class="btn btn-primary">Guardar intervención</button>
        </div>
    </form>
</div>
@endsection
