{{--
    Pestañas de filtro con conteo. Cada pestaña es un enlace que conserva los demás filtros.
    <x-filter-tabs param="estado" :current="$filters['estado'] ?? null"
        :tabs="[null => ['Todas', 12], 'activa' => ['Activas', 9]]" />
--}}
@props(['param', 'current' => null, 'tabs' => [], 'label' => 'Filtrar'])

<nav aria-label="{{ $label }}" {{ $attributes->merge(['class' => '-mx-1 flex gap-1 overflow-x-auto px-1 pb-1']) }}>
    @foreach($tabs as $value => [$text, $count])
        @php
            $value = $value === '' ? null : $value;
            $active = (string) $current === (string) $value;
            $url = request()->fullUrlWithQuery([$param => $value, 'page' => null]);
        @endphp
        <a href="{{ $url }}" @if($active) aria-current="page" @endif
            class="inline-flex shrink-0 items-center gap-2 rounded-lg border px-3 py-1.5 text-sm font-medium whitespace-nowrap transition-colors
                {{ $active ? 'border-brand-200 bg-brand-50 text-brand-800' : 'border-transparent text-slate-600 hover:bg-white hover:text-slate-900' }}">
            {{ $text }}
            @if($count !== null)
                <span class="rounded-md px-1.5 text-xs tabular {{ $active ? 'bg-brand-100 text-brand-800' : 'bg-slate-200/70 text-slate-700' }}">{{ $count }}</span>
            @endif
        </a>
    @endforeach
</nav>
