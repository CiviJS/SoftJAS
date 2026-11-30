{{--
    Paginación de SoftJAS (vista por defecto, ver AppServiceProvider).
    - Móvil: Anterior · "Página X de Y" · Siguiente (botones grandes, fáciles de tocar).
    - Escritorio: rango mostrado + números con elipsis (1 … 4 5 [6] 7 8 … 20).
    Conserva los filtros activos porque los listados usan ->withQueryString().
--}}
@if ($paginator->hasPages())
    @php
        $arrow = fn ($dir) => $dir === 'prev' ? 'M15 19l-7-7 7-7' : 'M9 5l7 7-7 7';
        $pageClass = 'inline-flex min-w-9 h-9 items-center justify-center rounded-lg px-2.5 text-sm font-medium tabular transition-colors';
    @endphp

    <nav role="navigation" aria-label="Paginación" class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">

        <p class="hidden text-sm text-slate-600 sm:block">
            Mostrando <span class="font-semibold text-slate-900 tabular">{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }}</span>
            de <span class="font-semibold text-slate-900 tabular">{{ $paginator->total() }}</span>
        </p>

        {{-- Móvil --}}
        <div class="flex items-center justify-between gap-2 sm:hidden">
            @if ($paginator->onFirstPage())
                <span class="btn btn-secondary pointer-events-none opacity-50" aria-disabled="true">Anterior</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="btn btn-secondary">Anterior</a>
            @endif

            <span class="text-sm text-slate-600 tabular">Página <span class="font-semibold text-slate-900">{{ $paginator->currentPage() }}</span> de {{ $paginator->lastPage() }}</span>

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="btn btn-secondary">Siguiente</a>
            @else
                <span class="btn btn-secondary pointer-events-none opacity-50" aria-disabled="true">Siguiente</span>
            @endif
        </div>

        {{-- Escritorio --}}
        <ul class="hidden items-center gap-1 sm:flex">
            <li>
                @if ($paginator->onFirstPage())
                    <span class="{{ $pageClass }} text-slate-300" aria-disabled="true" aria-label="Página anterior">
                        <svg class="size-4" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $arrow('prev') }}" /></svg>
                    </span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="{{ $pageClass }} text-slate-600 hover:bg-slate-100" aria-label="Página anterior">
                        <svg class="size-4" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $arrow('prev') }}" /></svg>
                    </a>
                @endif
            </li>

            @foreach ($elements as $element)
                @if (is_string($element))
                    <li><span class="{{ $pageClass }} text-slate-400" aria-hidden="true">…</span></li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        <li>
                            @if ($page == $paginator->currentPage())
                                <span class="{{ $pageClass }} bg-brand-600 text-white" aria-current="page">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}" class="{{ $pageClass }} text-slate-700 hover:bg-slate-100" aria-label="Ir a la página {{ $page }}">{{ $page }}</a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach

            <li>
                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="{{ $pageClass }} text-slate-600 hover:bg-slate-100" aria-label="Página siguiente">
                        <svg class="size-4" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $arrow('next') }}" /></svg>
                    </a>
                @else
                    <span class="{{ $pageClass }} text-slate-300" aria-disabled="true" aria-label="Página siguiente">
                        <svg class="size-4" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $arrow('next') }}" /></svg>
                    </span>
                @endif
            </li>
        </ul>
    </nav>
@endif
