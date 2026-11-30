@extends('auth.partials.shell')
@section('title', 'Ingresar')

@section('auth-content')
    <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Ingresar</h1>
    <p class="mt-1 text-sm text-slate-600">Usa la cuenta que te entregó el superusuario de la planta.</p>

    @if($errors->any())
        <div role="alert" class="alert alert-error mt-6">
            <svg class="mt-0.5 size-4 shrink-0" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <div>@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>
        </div>
    @endif

    <form action="{{ route('login') }}" method="POST" class="mt-6 space-y-5">
        @csrf

        <div>
            <label for="email" class="field-label">Correo</label>
            <input id="email" name="email" type="email" required autofocus autocomplete="username"
                value="{{ old('email') }}" placeholder="tu.nombre@empresa.com" class="field-input"
                @error('email') aria-invalid="true" @enderror>
        </div>

        <div>
            <label for="password" class="field-label">Contraseña</label>
            <input id="password" name="password" type="password" required autocomplete="current-password" class="field-input">
        </div>

        <label class="flex cursor-pointer items-center gap-2.5 text-sm text-slate-700 select-none">
            <input id="remember" name="remember" type="checkbox" class="size-4 rounded border-slate-300">
            Mantener la sesión abierta en este equipo
        </label>

        <button type="submit" class="btn btn-primary w-full py-2.5">Ingresar</button>
    </form>

    <p class="mt-8 text-sm text-slate-500">¿No tienes cuenta o la olvidaste? Pídesela al superusuario de la planta.</p>
@endsection

