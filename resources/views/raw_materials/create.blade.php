@extends('layouts.app')

@section('title', 'Nueva Materia Prima')
@section('header', 'Catálogo de Materia Prima')

@section('content')
<div class="mx-auto max-w-2xl">

    <x-page-header title="Registrar nuevo material"
        subtitle="Crea la ficha en el catálogo. Si la carga llega ahora, regístrala abajo; si no, el stock inicia en cero.">
        <x-back-link :href="route('raw-materials.index')" />
    </x-page-header>

    <form action="{{ route('raw-materials.store') }}" method="POST" class="panel">
        @csrf
        <div class="panel-header">
            <h3 class="panel-title">Ficha técnica del insumo</h3>
        </div>
        <div class="panel-body">
            @include('raw_materials.partials.form-fields', ['typeMaterials' => $typeMaterials, 'withInitialStock' => true])

            <div class="form-actions">
                <a href="{{ route('raw-materials.index') }}" class="btn btn-ghost">Cancelar</a>
                <button type="submit" class="btn btn-primary">Guardar en catálogo</button>
            </div>
        </div>
    </form>
</div>
@endsection
