@extends('layouts.app')

@section('title', 'Mi cuenta')
@section('header', 'Mi cuenta')

@section('content')
<div class="mx-auto max-w-2xl">

    <section class="panel mb-6 flex items-center gap-4 p-5 sm:p-6">
        <span class="flex size-14 shrink-0 items-center justify-center rounded-full bg-brand-100 text-lg font-semibold text-brand-800" aria-hidden="true">{{ $user->initials }}</span>
        <div class="min-w-0">
            <h2 class="truncate text-lg font-semibold text-slate-900">{{ $user->name }}</h2>
            <p class="truncate text-sm text-slate-600">{{ $user->email }}</p>
            <div class="mt-1.5">@include('users.partials.role-badge', ['role' => $user->role])</div>
        </div>
    </section>

    <form action="{{ route('profile.password') }}" method="POST" class="panel">
        @csrf
        @method('PUT')
        <div class="panel-header"><h3 class="panel-title">Cambiar contraseña</h3></div>
        <div class="panel-body">
            <div>
                <label for="current_password" class="field-label">Contraseña actual</label>
                <input type="password" name="current_password" id="current_password" required autocomplete="current-password" class="field-input"
                    @error('current_password') aria-invalid="true" aria-describedby="current_password-error" @enderror>
                <x-field-error name="current_password" />
            </div>
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div>
                    <label for="password" class="field-label">Contraseña nueva</label>
                    <input type="password" name="password" id="password" required minlength="8" autocomplete="new-password" class="field-input"
                        aria-describedby="password-hint @error('password') password-error @enderror"
                        @error('password') aria-invalid="true" @enderror>
                    <x-field-error name="password" />
                </div>
                <div>
                    <label for="password_confirmation" class="field-label">Repite la nueva</label>
                    <input type="password" name="password_confirmation" id="password_confirmation" required autocomplete="new-password" class="field-input">
                </div>
            </div>
            <p id="password-hint" class="field-hint">Mínimo 8 caracteres, con letras y números.</p>
            <div class="form-actions">
                <span></span>
                <button type="submit" class="btn btn-primary">Cambiar contraseña</button>
            </div>
        </div>
    </form>
</div>
@endsection
