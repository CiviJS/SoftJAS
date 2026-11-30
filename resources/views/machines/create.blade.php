@extends('layouts.app')

@section('title', 'Registrar Máquina')
@section('header', 'Control de Maquinaria')

@section('content')
<div class="mx-auto max-w-3xl">

    <x-page-header title="Registrar nuevo equipo"
        subtitle="Datos técnicos y plan de mantenimiento con los que se calculan las alertas del dashboard.">
        <x-back-link :href="route('machines.index')" />
    </x-page-header>

    <form action="{{ route('machines.store') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
        @csrf

        @include('machines.partials.form-fields')

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-between">
            <a href="{{ route('machines.index') }}" class="btn btn-ghost">Cancelar</a>
            <button type="submit" class="btn btn-primary">Guardar máquina</button>
        </div>
    </form>
</div>
@endsection
