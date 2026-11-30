@extends('layouts.app')

@section('title', 'Editar ' . $material->name)
@section('header', 'Catálogo de Materia Prima')

@section('content')
<div class="mx-auto max-w-2xl">

    <x-page-header :title="'Editar: ' . $material->name"
        :subtitle="'Creada por ' . $material->creator->name . ' el ' . $material->created_at?->format('d/m/Y') . '. Las existencias solo cambian con ingresos, consumos y desechos.'">
        <x-back-link :href="route('raw-materials.index')" />
    </x-page-header>

    <form action="{{ route('raw-materials.update', $material) }}" method="POST" class="panel">
        @csrf
        @method('PUT')
        <div class="panel-header">
            <h3 class="panel-title">Ficha técnica</h3>
            <span class="text-sm text-slate-600 tabular">Existencia actual: {{ $material->unidades }} uds</span>
        </div>
        <div class="panel-body">
            @include('raw_materials.partials.form-fields', ['typeMaterials' => $typeMaterials, 'material' => $material])

            <p class="rounded-lg bg-slate-50 px-3.5 py-2.5 text-xs text-slate-600">
                Si cambias el contenido por envase, el total neto se recalcula sobre las {{ $material->unidades }} unidades en bodega.
            </p>

            <div class="form-actions">
                <a href="{{ route('raw-materials.index') }}" class="btn btn-ghost">Cancelar</a>
                <button type="submit" class="btn btn-primary">Guardar cambios</button>
            </div>
        </div>
    </form>

    {{-- Zona de peligro separada del formulario principal --}}
    <section class="mt-6 flex flex-col gap-3 rounded-xl border border-danger-200 bg-white p-5 sm:flex-row sm:items-center sm:justify-between" aria-labelledby="danger-title">
        <div>
            <h3 id="danger-title" class="text-sm font-semibold text-slate-900">Desactivar material</h3>
            <p class="mt-0.5 text-sm text-slate-600">Deja de aparecer en el catálogo. Sus movimientos históricos se conservan.</p>
        </div>
        <form action="{{ route('raw-materials.delete', $material) }}" method="POST"
            data-confirm="¿Desactivar «{{ $material->name }}» del catálogo?">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-danger">Desactivar</button>
        </form>
    </section>
</div>
@endsection
