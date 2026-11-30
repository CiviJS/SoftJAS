@extends('layouts.app')

@section('title', 'Nuevo usuario')
@section('header', 'Administración')

@section('content')
<div class="mx-auto max-w-3xl">
    <x-page-header title="Nuevo usuario" subtitle="Crea la cuenta y entrégale a la persona su correo y la contraseña temporal.">
        <x-back-link :href="route('users.index')" />
    </x-page-header>

    <form action="{{ route('users.store') }}" method="POST" class="space-y-5" autocomplete="off">
        @csrf
        @include('users.partials.form')

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-between">
            <a href="{{ route('users.index') }}" class="btn btn-ghost">Cancelar</a>
            <button type="submit" class="btn btn-primary">Crear cuenta</button>
        </div>
    </form>
</div>
@endsection
