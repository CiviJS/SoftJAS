@extends('layouts.app')

@section('title', 'Registrar Producto')
@section('header', 'Catálogo de Productos')

@section('content')
<div class="mx-auto max-w-2xl">

    <x-page-header title="Registrar nueva referencia"
        subtitle="Crea el producto en el catálogo. El stock inicia en cero y aumenta con los registros de producción.">
        <x-back-link :href="route('products.index')" />
    </x-page-header>

    <form action="{{ route('products.store') }}" method="POST" class="panel">
        @csrf
        <div class="panel-header">
            <h3 class="panel-title">Especificaciones del producto</h3>
        </div>

        <div class="panel-body">
            <div>
                <label for="name" class="field-label">Nombre comercial / cliente <span class="field-required" aria-hidden="true">*</span></label>
                <input type="text" name="name" id="name" required maxlength="255" value="{{ old('name') }}"
                    placeholder="Ej: Funda azul bananera" class="field-input"
                    @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                <x-field-error name="name" />
            </div>

            <div>
                <label for="specification" class="field-label">Especificación técnica (medidas / calibre) <span class="field-required" aria-hidden="true">*</span></label>
                <input type="text" name="specification" id="specification" required maxlength="255" value="{{ old('specification') }}"
                    placeholder="Ej: 32 × 65 × 0.5" class="field-input font-data"
                    @error('specification') aria-invalid="true" aria-describedby="specification-error" @enderror>
                <x-field-error name="specification" />
            </div>

            <div>
                <label for="notes" class="field-label">Notas <span class="field-optional">Opcional</span></label>
                <textarea name="notes" id="notes" rows="4" maxlength="1000"
                    placeholder="Detalles del empaque, requerimientos del cliente…" class="field-input resize-y"
                    @error('notes') aria-invalid="true" aria-describedby="notes-error" @enderror>{{ old('notes') }}</textarea>
                <x-field-error name="notes" />
            </div>

            <div class="form-actions">
                <a href="{{ route('products.index') }}" class="btn btn-ghost">Cancelar</a>
                <button type="submit" class="btn btn-primary">Guardar referencia</button>
            </div>
        </div>
    </form>
</div>
@endsection
