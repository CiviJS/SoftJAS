{{-- Marco compartido de las pantallas sin sesión (login y primer acceso). Secciones: title, auth-content --}}
<!DOCTYPE html>
<html lang="es" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0d2630">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title') · POLYMERS JAS</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('Cosmico.ico') }}">
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full bg-brand-950">
    <div class="grid min-h-dvh lg:grid-cols-[1fr_minmax(0,32rem)]">

        {{-- Lado de marca (escritorio) --}}
        <section class="relative hidden overflow-hidden lg:flex lg:flex-col lg:justify-between lg:p-12" aria-hidden="true">
            <div class="flex items-center gap-3">
                <img src="{{ asset('Cosmico.ico') }}" alt="" class="size-10 rounded-xl">
                <span class="text-lg font-semibold tracking-tight text-white">POLYMERS JAS</span>
            </div>

            <div class="max-w-md page-enter">
                <p class="text-3xl leading-tight font-semibold tracking-tight text-balance text-white">
                    Inventario, kardex y maquinaria de la planta en un solo lugar.
                </p>
                <ul class="mt-8 space-y-3 text-sm text-slate-300">
                    <li class="flex items-center gap-3"><span class="dot size-2 bg-brand-300"></span>Cada movimiento queda con el nombre de quien lo registró</li>
                    <li class="flex items-center gap-3"><span class="dot size-2 bg-brand-300"></span>Alertas de stock mínimo y mantenimientos vencidos</li>
                    <li class="flex items-center gap-3"><span class="dot size-2 bg-brand-300"></span>Hoja de vida de cada equipo</li>
                </ul>
            </div>

            <p class="text-xs text-slate-500">Software de Jornada, Activos y Soporte</p>
        </section>

        {{-- Formulario --}}
        <main class="flex items-center justify-center bg-canvas px-4 py-10 sm:px-10 lg:rounded-l-3xl">
            <div class="w-full max-w-sm page-enter">
                <div class="mb-8 lg:hidden">
                    <img src="{{ asset('Cosmico.ico') }}" alt="" class="mb-3 size-10 rounded-xl">
                    <p class="text-lg font-semibold text-slate-900">POLYMERS JAS</p>
                </div>
                @yield('auth-content')
            </div>
        </main>
    </div>
</body>
</html>
