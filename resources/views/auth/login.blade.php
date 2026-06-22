<!DOCTYPE html>
<html lang="es" class="h-full bg-slate-900">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceso al Sistema — SoftJAS</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <style type="text/tailwindcss">
        @theme {
            --font-sans: 'Inter', sans-serif;
            --font-mono: 'JetBrains Mono', monospace;
        }
        .font-data { font-family: 'JetBrains Mono', monospace; }
    </style>
</head>
<body class="h-full font-sans antialiased bg-slate-950 flex items-center justify-center p-4">

    {{-- Efecto de iluminación sutil de fondo industrial --}}
    <div class="absolute inset-0 bg-[radial-gradient(circle_at_center,rgba(99,102,241,0.06),transparent_65%)] pointer-events-none"></div>

    {{-- Contenedor Principal con animación Fade-In --}}
    <div x-data="{ init: false }" 
         x-init="setTimeout(() => init = true, 50)"
         x-show="init"
         x-transition:enter="transition ease-out duration-600"
         x-transition:enter-start="opacity-0 backdrop-blur-none scale-98"
         x-transition:enter-end="opacity-100 backdrop-blur-sm scale-100"
         class="w-full max-w-[440px] bg-slate-900/80 border border-slate-800 rounded-2xl shadow-2xl overflow-hidden relative z-10 backdrop-blur-md">
        
        <div class="p-8 sm:p-10">
            
            {{-- Encabezado con Isotipo Limpio --}}
            <div class="flex flex-col items-center mb-8">
                <div class="w-11 h-11 rounded-xl bg-indigo-500 flex items-center justify-center shadow-lg shadow-indigo-500/20 mb-3.5">
                    <img src='{{ asset('Cosmico.ico') }}'>
                </div>
                <h1 class="text-xl font-bold text-white tracking-tight">Control de Planta</h1>
                <p class="text-xs text-slate-400 font-data mt-1 uppercase tracking-wider">Módulo de Autenticación</p>
            </div>

            {{-- Bloque de errores nativo y estilizado --}}
            @if($errors->any())
                <div class="mb-5 p-3.5 bg-red-500/10 border border-red-500/20 text-red-400 rounded-xl flex items-start gap-3">
                    <svg class="w-4 h-4 flex-shrink-0 mt-0.5 text-red-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.46 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                    <div class="text-xs font-medium leading-relaxed">
                        @foreach($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Formulario POST hacia tus rutas --}}
            <form action="{{ route('login') }}" method="POST" class="space-y-5">
                @csrf

                <div>
                    <label for="email" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">
                        Correo Electrónico
                    </label>
                    <input id="email" name="email" type="email" required autocomplete="email" 
                           value="{{ old('email') }}" placeholder="usuario@empresa.com"
                           class="w-full bg-slate-950/60 border @error('email') border-red-500/40 focus:border-red-500 @else border-slate-800 focus:border-indigo-500 @enderror rounded-xl px-4 py-3 text-sm text-white placeholder-slate-600 focus:outline-none transition-all duration-150 font-sans">
                </div>

                <div>
                    <div class="flex items-center justify-between mb-2">
                        <label for="password" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider">
                            Contraseña del Operario
                        </label>
                    </div>
                    <input id="password" name="password" type="password" required autocomplete="current-password"
                           placeholder="••••••••"
                           class="w-full bg-slate-950/60 border @error('password') border-red-500/40 focus:border-red-500 @else border-slate-800 focus:border-indigo-500 @enderror rounded-xl px-4 py-3 text-sm text-white placeholder-slate-600 focus:outline-none transition-all duration-150">
                </div>

                <div class="flex items-center pt-1">
                    <label class="flex items-center gap-2.5 cursor-pointer group select-none">
                        <input id="remember" name="remember" type="checkbox" 
                               class="rounded border-slate-800 text-indigo-500 focus:ring-0 focus:ring-offset-0 bg-slate-950 h-4 w-4 transition-all checked:bg-indigo-500 cursor-pointer">
                        <span class="text-xs text-slate-400 group-hover:text-slate-300 transition-colors">Mantener la sesión abierta en esta máquina</span>
                    </label>
                </div>

                <div class="pt-2">
                    <button type="submit" 
                            class="w-full bg-indigo-600 hover:bg-indigo-500 text-white font-medium text-sm py-3 px-4 rounded-xl shadow-lg shadow-indigo-600/10 hover:shadow-indigo-500/20 focus:outline-none transition-all duration-150 cursor-pointer text-center">
                        Ingresar al Panel de Producción
                    </button>
                </div>
            </form>

        </div>
        
        {{-- Indicador estético inferior del sistema --}}
        <div class="px-8 py-3.5 bg-slate-950/40 border-t border-slate-800/60 flex items-center justify-between text-[11px] text-slate-500 font-data">
            <span>TERMINAL ID: {{ strtoupper(substr(md5(request()->ip()), 0, 6)) }}</span>
            <div class="flex items-center gap-1.5">
                <span class="w-1 h-1 rounded-full bg-emerald-500"></span>
                <span class="uppercase">En Línea</span>
            </div>
        </div>
    </div>

</body>
</html>