@extends('auth.partials.shell')
@section('title', 'Primer acceso')

@section('auth-content')
    <span class="badge badge-warn mb-4">Primer acceso</span>
    <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Crea la cuenta del superusuario</h1>
    <p class="mt-1 text-sm text-slate-600">
        Esta pantalla aparece una sola vez. La cuenta que crees aquí será la única que puede crear y administrar los usuarios de la planta.
    </p>

    @if($errors->any())
        <div role="alert" class="alert alert-error mt-6">
            <div>@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>
        </div>
    @endif

    <form action="{{ route('setup') }}" method="POST" class="mt-6 space-y-5">
        @csrf

        <div>
            <label for="name" class="field-label">Tu nombre</label>
            <input id="name" name="name" type="text" required autofocus maxlength="120" autocomplete="name"
                value="{{ old('name') }}" placeholder="Ej: Laura Martínez" class="field-input"
                @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
            <x-field-error name="name" />
        </div>

        <div>
            <label for="email" class="field-label">Correo</label>
            <input id="email" name="email" type="email" required autocomplete="username"
                value="{{ old('email') }}" class="field-input"
                @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
            <x-field-error name="email" />
        </div>

        <div>
            <label for="password" class="field-label">Contraseña</label>
            <input id="password" name="password" type="password" required minlength="10" autocomplete="new-password" class="field-input"
                aria-describedby="password-hint @error('password') password-error @enderror"
                @error('password') aria-invalid="true" @enderror>
            <p id="password-hint" class="field-hint">Mínimo 10 caracteres, con letras y números.</p>
            <x-field-error name="password" />
        </div>

        <div>
            <label for="password_confirmation" class="field-label">Repite la contraseña</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="field-input">
        </div>

        <button type="submit" class="btn btn-primary w-full py-2.5">Crear superusuario y entrar</button>
    </form>
@endsection

