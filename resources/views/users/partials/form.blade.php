{{-- Formulario de usuario (crear / editar). Variable opcional: $user --}}
@php
    $user = $user ?? null;
    $isSuper = $user?->isSuperAdmin();
    $selectedRole = old('role', $user->role ?? \App\Models\User::OPERADOR);
@endphp

<section class="panel" aria-labelledby="sec-data">
    <div class="panel-header"><h3 id="sec-data" class="panel-title">Datos de la persona</h3></div>
    <div class="panel-body">
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
                <label for="name" class="field-label">Nombre completo <span class="field-required" aria-hidden="true">*</span></label>
                <input type="text" name="name" id="name" required maxlength="120" autocomplete="off" value="{{ old('name', $user?->name) }}"
                    placeholder="Ej: Carlos Ruiz" class="field-input"
                    @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                <x-field-error name="name" />
            </div>
            <div>
                <label for="email" class="field-label">Correo <span class="field-required" aria-hidden="true">*</span></label>
                <input type="email" name="email" id="email" required maxlength="255" autocomplete="off" value="{{ old('email', $user?->email) }}"
                    placeholder="carlos.ruiz@empresa.com" class="field-input"
                    @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                <x-field-error name="email" />
            </div>
        </div>
    </div>
</section>

<fieldset class="panel">
    <legend class="sr-only">Rol</legend>
    <div class="panel-header">
        <p class="panel-title" aria-hidden="true">Rol</p>
        <a href="{{ route('users.roles') }}" class="text-sm font-medium text-brand-700 hover:underline" target="_blank">¿Qué puede hacer cada rol?</a>
    </div>
    <div class="p-5 sm:p-6">
        @if($isSuper)
            <input type="hidden" name="role" value="superadmin">
            <div class="flex items-start gap-3 rounded-lg bg-warn-50 px-4 py-3 text-sm text-warn-800">
                @include('users.partials.role-badge', ['role' => 'superadmin'])
                <p>Esta es la cuenta del superusuario: su rol no cambia y no se puede desactivar.</p>
            </div>
        @else
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                @foreach([\App\Models\User::ADMIN, \App\Models\User::OPERADOR] as $role)
                    <label class="relative">
                        <input type="radio" name="role" value="{{ $role }}" class="peer sr-only" required @checked($selectedRole === $role)>
                        <span class="choice items-start text-left peer-checked:border-brand-500 peer-checked:bg-brand-50 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-brand-500">
                            <span>{{ \App\Models\User::ROLES[$role][0] }}</span>
                            <span class="text-xs font-normal text-slate-600">{{ \App\Models\User::ROLES[$role][1] }}</span>
                        </span>
                    </label>
                @endforeach
            </div>
            <x-field-error name="role" />
        @endif
    </div>
</fieldset>

<section class="panel" aria-labelledby="sec-pass">
    <div class="panel-header">
        <h3 id="sec-pass" class="panel-title">{{ $user ? 'Restablecer contraseña' : 'Contraseña temporal' }}</h3>
        @if($user)<span class="text-xs text-slate-500">Déjala vacía para no cambiarla</span>@endif
    </div>
    <div class="panel-body" x-data="{ show: false }">
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
                <label for="password" class="field-label">Contraseña @unless($user)<span class="field-required" aria-hidden="true">*</span>@endunless</label>
                <input :type="show ? 'text' : 'password'" type="password" name="password" id="password" @unless($user) required @endunless minlength="8"
                    autocomplete="new-password" class="field-input"
                    aria-describedby="password-hint @error('password') password-error @enderror"
                    @error('password') aria-invalid="true" @enderror>
                <x-field-error name="password" />
            </div>
            <div>
                <label for="password_confirmation" class="field-label">Repite la contraseña</label>
                <input :type="show ? 'text' : 'password'" type="password" name="password_confirmation" id="password_confirmation" autocomplete="new-password" class="field-input">
            </div>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-2">
            <p id="password-hint" class="field-hint mt-0">Mínimo 8 caracteres, con letras y números. Entrégasela a la persona; luego puede cambiarla en «Mi cuenta».</p>
            <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" x-model="show" class="size-4 rounded"> Mostrar</label>
        </div>
    </div>
</section>

@if($user && !$isSuper)
    <section class="panel flex items-center justify-between gap-4 p-5 sm:p-6" aria-labelledby="sec-active">
        <div>
            <h3 id="sec-active" class="panel-title">Cuenta activa</h3>
            <p class="mt-0.5 text-sm text-slate-600">Si la desactivas, la persona pierde el acceso de inmediato. Sus registros se conservan.</p>
        </div>
        <label class="relative inline-flex cursor-pointer items-center">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" class="peer sr-only" @checked(old('is_active', $user->is_active))>
            <span class="h-6 w-11 rounded-full bg-slate-300 transition-colors peer-checked:bg-ok-500 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-brand-500"></span>
            <span class="absolute top-0.5 left-0.5 size-5 rounded-full bg-white shadow transition-transform peer-checked:translate-x-5"></span>
            <span class="sr-only">Cuenta activa</span>
        </label>
    </section>
@endif
