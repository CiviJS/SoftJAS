<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0d2630">
    <title>@yield('title') · POLYMERS JAS</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('Cosmico.ico') }}">
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

@php
    $user = auth()->user();
    // Navegación: [grupo => [[ruta, patrón activo, etiqueta, ícono, permiso]]]. Solo se muestra lo que el rol puede usar.
    $navigation = [
        'General' => [
            ['dashboard', 'dashboard', 'Panel general', 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6', null],
        ],
        'Inventario' => [
            ['raw-materials.index', 'raw-materials.*', 'Materia prima', 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4', 'operate'],
            ['products.index', 'products.*', 'Producto terminado', 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2', 'operate'],
            ['inventory.movements.index', 'inventory.movements.*', 'Kardex', 'M7 16V4m0 0L3 8m4-4l4 4m6 0v12m0 0l4-4m-4 4l-4-4', 'operate'],
            ['type-materials.index', 'type-materials.*', 'Clasificaciones', 'M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z', 'manage-catalog'],
        ],
        'Maquinaria' => [
            ['machines.index', 'machines.*', 'Equipos', 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z M15 12a3 3 0 11-6 0 3 3 0 016 0z', 'operate'],
            ['maintenances.index', 'maintenances.*', 'Mantenimientos', 'M11 4a2 2 0 114 0v1a1 1 0 001 1h3a1 1 0 011 1v3a1 1 0 01-1 1h-1a2 2 0 100 4h1a1 1 0 011 1v3a1 1 0 01-1 1h-3a1 1 0 01-1-1v-1a2 2 0 10-4 0v1a1 1 0 01-1 1H7a1 1 0 01-1-1v-3a1 1 0 00-1-1H4a2 2 0 110-4h1a1 1 0 001-1V7a1 1 0 011-1h3a1 1 0 001-1V4z', 'register-maintenance'],
        ],
        'Administración' => [
            ['users.index', 'users.index|users.create|users.edit', 'Usuarios', 'M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z', 'view-users'],
            ['users.roles', 'users.roles', 'Roles y permisos', 'M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z', 'view-users'],
        ],
    ];
    $roleTone = [
        'superadmin' => 'bg-amber-400/15 text-amber-200 ring-amber-300/30',
        'admin' => 'bg-brand-400/15 text-brand-200 ring-brand-300/30',
        'operador' => 'bg-white/10 text-slate-200 ring-white/15',
    ];
@endphp

<body x-data="{
        isDesktop: window.matchMedia('(min-width: 1024px)').matches,
        sidebarOpen: window.matchMedia('(min-width: 1024px)').matches,
    }"
    x-init="window.matchMedia('(min-width: 1024px)').addEventListener('change', e => { isDesktop = e.matches; sidebarOpen = e.matches })"
    :data-sidebar="sidebarOpen ? 'open' : 'closed'"
    @keydown.escape.window="if (!isDesktop) sidebarOpen = false">

    <a href="#contenido"
        class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-brand-700 focus:shadow-lg">
        Saltar al contenido
    </a>

    {{-- Fondo oscuro al abrir el menú en móvil --}}
    <div x-cloak x-show="sidebarOpen && !isDesktop" x-transition.opacity @click="sidebarOpen = false"
        class="fixed inset-0 z-30 bg-slate-950/50 lg:hidden" aria-hidden="true"></div>

    {{-- ═══════════════════ BARRA LATERAL ═══════════════════ --}}
    <aside id="app-sidebar" :inert="!sidebarOpen"
        class="app-sidebar fixed inset-y-0 left-0 z-40 flex h-dvh w-64 flex-col border-r border-white/5 bg-brand-950 text-white">

        {{-- Marca --}}
        <div class="flex items-center gap-3 border-b border-white/8 px-5 py-4">
            <img src="{{ asset('Cosmico.ico') }}" alt="" class="size-8 shrink-0 rounded-lg">
            <div class="min-w-0">
                <p class="text-sm font-semibold tracking-tight text-white">POLYMERS JAS</p>
                <p class="truncate text-xs text-slate-400">Control de planta</p>
            </div>
        </div>

        {{-- Navegación --}}
        <nav class="flex-1 space-y-5 overflow-y-auto px-3 py-4" aria-label="Navegación principal">
            @foreach($navigation as $group => $items)
                @php $visible = array_filter($items, fn ($i) => $i[4] === null || $user?->can($i[4])); @endphp
                @if($visible)
                    <div>
                        <p class="px-3 pb-1.5 text-xs font-medium tracking-wide text-slate-400 uppercase">{{ $group }}</p>
                        <ul class="space-y-0.5">
                            @foreach($visible as [$route, $pattern, $label, $icon])
                                @php $active = request()->routeIs(...explode('|', $pattern)); @endphp
                                <li>
                                    <a href="{{ route($route) }}"
                                        @if($active) aria-current="page" @endif
                                        @click="if (!isDesktop) sidebarOpen = false"
                                        class="group relative flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors duration-150
                                            {{ $active ? 'bg-white/10 text-white' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                                        <svg class="size-4 shrink-0 transition-colors {{ $active ? 'text-brand-200' : 'text-slate-400 group-hover:text-slate-200' }}" aria-hidden="true"
                                            fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}" />
                                        </svg>
                                        {{ $label }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            @endforeach
        </nav>

        {{-- Usuario --}}
        @auth
            <div class="border-t border-white/8 px-3 py-3">
                <div class="flex items-center gap-3 rounded-lg px-2 py-1.5">
                    <a href="{{ route('profile') }}" class="flex min-w-0 flex-1 items-center gap-3 rounded-lg hover:opacity-90" title="Mi cuenta">
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-brand-700 text-xs font-semibold text-white" aria-hidden="true">
                            {{ $user->initials }}
                        </span>
                        <span class="min-w-0">
                            <span class="block truncate text-sm font-medium text-slate-100">{{ $user->name }}</span>
                            <span class="mt-0.5 inline-flex rounded px-1.5 text-[11px] font-medium ring-1 ring-inset {{ $roleTone[$user->role] ?? $roleTone['operador'] }}">{{ $user->role_label }}</span>
                        </span>
                    </a>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="btn-icon text-slate-400 hover:bg-white/10 hover:text-white"
                            aria-label="Cerrar sesión" title="Cerrar sesión">
                            <svg class="size-4" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                            </svg>
                        </button>
                    </form>
                </div>
            </div>
        @endauth

        <p class="border-t border-white/8 px-4 py-2 text-center text-xs text-slate-500">POLYMERS JAS v2.1</p>
    </aside>

    {{-- ═══════════════════ CONTENIDO ═══════════════════ --}}
    <div class="app-main flex min-h-dvh min-w-0 flex-col">

        <header class="app-topbar sticky top-0 z-20 flex h-14 items-center justify-between gap-3 border-b border-slate-200 bg-white/90 px-4 backdrop-blur-md sm:px-6">
            <div class="flex min-w-0 items-center gap-3">
                <button type="button" @click="sidebarOpen = !sidebarOpen" class="btn-icon -ml-1.5"
                    aria-controls="app-sidebar" :aria-expanded="sidebarOpen.toString()"
                    :aria-label="sidebarOpen ? 'Ocultar menú' : 'Mostrar menú'" aria-label="Alternar menú">
                    <svg class="size-5" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
                <h1 class="truncate text-sm font-semibold text-slate-800">@yield('header')</h1>
            </div>

            <time datetime="{{ now()->toDateString() }}" class="hidden shrink-0 text-xs text-slate-500 tabular sm:block">
                {{ ucfirst(now()->locale('es')->isoFormat('dddd D [de] MMMM, YYYY')) }}
            </time>
        </header>

        <main id="contenido" tabindex="-1" class="mx-auto w-full max-w-7xl flex-1 px-4 py-6 focus:outline-none sm:px-6 lg:px-8 lg:py-8">

            @if(session('success'))
                <div role="status" class="alert alert-success mb-6">
                    <svg class="mt-0.5 size-5 shrink-0" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <p class="font-medium">{{ session('success') }}</p>
                </div>
            @endif

            @if(session('error'))
                <div role="alert" class="alert alert-error mb-6">
                    <svg class="mt-0.5 size-5 shrink-0" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                    <p class="font-medium">{{ session('error') }}</p>
                </div>
            @endif

            @if($errors->any())
                <div role="alert" class="alert alert-error mb-6">
                    <svg class="mt-0.5 size-5 shrink-0" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <div>
                        @if($errors->has('error'))
                            <p class="font-medium">{{ $errors->first('error') }}</p>
                        @endif
                        @php $fieldErrors = collect($errors->getMessages())->except('error')->flatten(); @endphp
                        @if($fieldErrors->isNotEmpty())
                            <p class="font-medium">Revisa {{ $fieldErrors->count() === 1 ? 'el campo marcado' : 'los ' . $fieldErrors->count() . ' campos marcados' }}:</p>
                            <ul class="mt-1 list-disc space-y-0.5 pl-5">
                                @foreach($fieldErrors as $error)<li>{{ $error }}</li>@endforeach
                            </ul>
                        @endif
                    </div>
                </div>
            @endif

            <div class="page-enter">
                @yield('content')
            </div>
        </main>
    </div>

</body>

</html>
