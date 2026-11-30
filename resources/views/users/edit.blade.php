@extends('layouts.app')

@section('title', 'Editar ' . $user->name)
@section('header', 'Administración')

@section('content')
<div class="mx-auto max-w-3xl">
    <x-page-header :title="$user->name" :subtitle="'Cuenta creada el ' . $user->created_at->locale('es')->isoFormat('D [de] MMMM [de] YYYY') . ($user->last_login_at ? ' · último ingreso ' . $user->last_login_at->locale('es')->diffForHumans() : ' · aún no ingresa')">
        <x-back-link :href="route('users.index')" />
    </x-page-header>

    <form action="{{ route('users.update', $user) }}" method="POST" class="space-y-5" autocomplete="off">
        @csrf
        @method('PUT')
        @include('users.partials.form', ['user' => $user])

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-between">
            <a href="{{ route('users.index') }}" class="btn btn-ghost">Cancelar</a>
            <button type="submit" class="btn btn-primary">Guardar cambios</button>
        </div>
    </form>
</div>
@endsection
