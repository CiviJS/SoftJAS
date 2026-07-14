<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Control de Planta — @yield('title')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap"
        rel="stylesheet">
    <link rel="icon" type="image/x-icon" href="{{ asset('Cosmico.ico') }}">
    <style type="text/tailwindcss">
        @theme {
            --font-sans: 'Inter', sans-serif;
            --font-mono: 'JetBrains Mono', monospace;
        }
        ::-webkit-scrollbar { width: 5px; height: 5px; }
        ::-webkit-scrollbar-track { background: #F1F5F9; }
        ::-webkit-scrollbar-thumb { background: #CBD5E1; border-radius: 99px; }
        ::-webkit-scrollbar-thumb:hover { background: #94A3B8; }

        .font-data { font-family: 'JetBrains Mono', monospace; }

        @keyframes pulse-dot {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.3; }
        }
        .pulse-dot { animation: pulse-dot 2.5s ease-in-out infinite; }

        .nav-active {
            background: rgba(99, 102, 241, 0.15);
            color: #A5B4FC;
            border: 1px solid rgba(99, 102, 241, 0.25);
        }
        .nav-active svg { color: #818CF8; }
    </style>
</head>

<body x-data="{ sidebarOpen: true }" class="bg-slate-50 font-sans text-slate-900 antialiased overflow-x-hidden">

    <div class="flex min-h-screen relative">

        {{-- ═══════════════════ SIDEBAR CON ANIMACIÓN ═══════════════════ --}}
        <aside x-show="sidebarOpen" x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="-translate-x-full" x-transition:enter-end="translate-x-0"
            x-transition:leave="transition ease-in duration-200" x-transition:leave-start="translate-x-0"
            x-transition:leave-end="-translate-x-full"
            class="w-64 bg-slate-900 text-white flex flex-col shadow-2xl fixed inset-y-0 left-0 z-20 h-screen border-r border-slate-800">

            {{-- Marca --}}
            <div class="px-5 py-4 border-b border-slate-700/50">
                <div class="flex items-center gap-3">
                    <div
                        class="w-8 h-8 rounded-lg bg-indigo-500 flex items-center justify-center shadow-lg shadow-indigo-500/40 flex-shrink-0">
                        <img src='{{ asset('Cosmico.ico') }}'>
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-white">SoftJAS</p>
                        <p class="text-xs text-slate-500 font-data mt-0.5">Jefatura - Almacen - Suministros</p>
                    </div>
                </div>
            </div>

            {{-- Estado del sistema --}}
            <div class="px-5 py-2.5 border-b border-slate-700/50 bg-slate-800/40">
                <div class="flex items-center gap-2">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 pulse-dot flex-shrink-0"></span>
                    <span class="text-xs text-slate-400 font-medium tracking-widest uppercase">Operativo</span>
                </div>
            </div>

            {{-- Navegación --}}
            <nav class="flex-1 px-3 py-3 space-y-0.5 overflow-y-auto">
                <p class="px-3 py-2 text-xs font-semibold text-slate-600 uppercase tracking-widest">General</p>

                <a href="{{ route('dashboard') }}"
                    class="group flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium text-slate-400 hover:text-white hover:bg-slate-700/60 transition-all duration-100 {{ request()->routeIs('dashboard') ? 'nav-active' : '' }}">
                    <svg class="w-4 h-4 flex-shrink-0 transition-colors" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                    </svg>
                    Dashboard
                </a>

                <p class="px-3 pt-3 pb-2 text-xs font-semibold text-slate-600 uppercase tracking-widest">Inventario</p>

                <a href="{{ route('raw-materials.index') }}"
                    class="group flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium text-slate-400 hover:text-white hover:bg-slate-700/60 transition-all duration-100 {{ request()->routeIs('raw-materials.*') ? 'nav-active' : '' }}">
                    <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                        stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                    </svg>
                    Materia Prima
                </a>

                <a href="{{ route('products.index') }}"
                    class="group flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium text-slate-400 hover:text-white hover:bg-slate-700/60 transition-all duration-100 {{ request()->routeIs('products.*') ? 'nav-active' : '' }}">
                    <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                        stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" />
                    </svg>
                    Productos Terminados
                </a>

                <a href="{{ route('inventory.movements.index') }}"
                    class="group flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium text-slate-400 hover:text-white hover:bg-slate-700/60 transition-all duration-100 {{ request()->routeIs('inventory.movements.*') ? 'nav-active' : '' }}">
                    <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                        stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M7 16V4m0 0L3 8m4-4l4 4m6 0v12m0 0l4-4m-4 4l-4-4" />
                    </svg>
                    Movimientos
                </a>

                <p class="px-3 pt-3 pb-2 text-xs font-semibold text-slate-600 uppercase tracking-widest">Maquinaria</p>

                <a href="{{ route('machines.index') }}"
                    class="group flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium text-slate-400 hover:text-white hover:bg-slate-700/60 transition-all duration-100 {{ request()->routeIs('machines.*') ? 'nav-active' : '' }}">
                    <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                        stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    Maquinaria
                </a>

                <a href="{{ route('maintenances.index') }}"
                    class="group flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium text-slate-400 hover:text-white hover:bg-slate-700/60 transition-all duration-100 {{ request()->routeIs('maintenances.*') ? 'nav-active' : '' }}">
                    <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                        stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M11 4a2 2 0 114 0v1a1 1 0 001 1h3a1 1 0 011 1v3a1 1 0 01-1 1h-1a2 2 0 100 4h1a1 1 0 011 1v3a1 1 0 01-1 1h-3a1 1 0 01-1-1v-1a2 2 0 10-4 0v1a1 1 0 01-1 1H7a1 1 0 01-1-1v-3a1 1 0 00-1-1H4a2 2 0 110-4h1a1 1 0 001-1V7a1 1 0 011-1h3a1 1 0 001-1V4z" />
                    </svg>
                    Mantenimientos
                </a>
            </nav>

            {{-- COMPONENTE DINÁMICO DE USUARIO LOGUEADO --}}
            @if(auth()->check())
                <div class="px-4 py-3.5 border-t border-slate-800 bg-slate-950/40 flex flex-col gap-2">
                    <div class="flex items-center gap-3">
                        <div
                            class="w-9 h-9 rounded-full bg-indigo-600/30 border border-indigo-500/30 flex items-center justify-center flex-shrink-0">
                            <span class="text-xs font-semibold text-indigo-300 uppercase">
                                {{ substr(auth()->user()->name, 0, 2) }}
                            </span>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-semibold text-slate-200 truncate">{{ auth()->user()->name }}</p>
                            <p class="text-[11px] text-slate-500 font-data truncate mt-0.5">{{ auth()->user()->email }}</p>
                        </div>
                    </div>

                    <div class="flex items-center justify-between mt-1 pt-1.5 border-t border-slate-800/60">
                        <div class="flex items-center gap-1.5">
                            <span class="w-1.5 h-1.5 rounded-full bg-indigo-400 pulse-dot"></span>
                            <span class="text-[10px] uppercase font-medium tracking-wider text-slate-400">Sesión
                                Activa</span>
                        </div>
                        <form action="{{ route('logout') }}" method="POST" class="inline">
                            @csrf
                            <button type="submit"
                                class="text-[11px] text-slate-400 hover:text-red-400 transition-colors cursor-pointer font-medium flex items-center gap-1">
                                Salir
                                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                </svg>
                            </button>
                        </form>
                    </div>
                </div>
            @endif

            {{-- Footer --}}
            <div class="px-4 py-2 border-t border-slate-800/80">
                <p class="text-[10px] text-slate-600 font-data text-center">v1.0 · {{ now()->format('Y') }}</p>
            </div>
        </aside>

        {{-- ═══════════════════ MAIN CONTENT CONTROLLER ══════════════════ --}}
        <div class="flex-1 flex flex-col min-w-0 transition-all duration-300" :class="sidebarOpen ? 'pl-64' : 'pl-0'">

            {{-- Header Fijo superior --}}
            <header
                class="bg-white border-b border-slate-200 h-14 flex items-center justify-between px-6 sticky top-0 z-10">
                <div class="flex items-center gap-3.5">
                    <button @click="sidebarOpen = !sidebarOpen"
                        class="p-1.5 text-slate-500 hover:text-indigo-600 hover:bg-slate-100 rounded-lg transition-all focus:outline-none cursor-pointer"
                        title="Alternar barra lateral">
                        <svg class="w-5 h-5 transition-transform duration-200" :class="!sidebarOpen ? 'rotate-180' : ''"
                            fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>

                    <div class="w-px h-4 bg-slate-200"></div>

                    <div class="flex items-center gap-2">
                        <div class="w-0.5 h-4 rounded-full bg-indigo-500"></div>
                        <h1 class="text-sm font-semibold text-slate-700 tracking-tight">@yield('header')</h1>
                    </div>
                </div>

                <div class="flex items-center gap-1.5 bg-slate-50 border border-slate-200 rounded-lg px-3 py-1.5">
                    <svg class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                        stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                    <span class="text-xs text-slate-500 font-data">{{ now()->format('d/m/Y') }}</span>
                </div>
            </header>

            {{-- Bloque dinámico del cuerpo --}}
            <main class="flex-1 p-8 overflow-y-auto">

                @if(session('success'))
                    <div
                        class="mb-6 max-w-7xl mx-auto bg-emerald-50 border border-emerald-200 text-emerald-800 p-4 rounded-xl flex items-center gap-3 shadow-sm">
                        <svg class="w-5 h-5 text-emerald-600 flex-shrink-0" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span class="text-sm font-medium">{{ session('success') }}</span>
                    </div>
                @endif

                @if(session('error'))
                    <div
                        class="mb-6 max-w-7xl mx-auto bg-rose-50 border border-rose-200 text-rose-800 p-4 rounded-xl flex items-center gap-3 shadow-sm">
                        <svg class="w-5 h-5 text-rose-600 flex-shrink-0" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                        <span class="text-sm font-medium">{{ session('error') }}</span>
                    </div>
                @endif


                @php
                    $showErrors = false;
                    if (isset($errors) && $errors instanceof \Illuminate\Support\ViewErrorBag) {
                        $showErrors = $errors->any();
                    }
                @endphp
                @if($showErrors && !request()->routeIs('login'))
                    <div
                        class="mb-6 flex items-start gap-3 px-4 py-3 bg-red-50 border border-red-200 text-red-800 rounded-xl">
                        <div class="w-5 h-5 rounded-full bg-red-500 flex items-center justify-center flex-shrink-0 mt-0.5">
                            <svg class="w-3 h-3 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                stroke-width="3">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </div>
                        <ul class="text-sm font-medium space-y-0.5">
                            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

</body>

</html>