{{--
    Buscador GET que conserva los demás filtros activos.
    <x-search-box placeholder="Buscar material…" :keep="['tipo','estado']" />  (slot opcional: más controles)
--}}
@props(['placeholder' => 'Buscar…', 'keep' => [], 'name' => 'q'])

<form method="GET" role="search" {{ $attributes->merge(['class' => 'flex flex-wrap items-center gap-2']) }}>
    @foreach($keep as $field)
        @if(filled(request($field)))
            <input type="hidden" name="{{ $field }}" value="{{ request($field) }}">
        @endif
    @endforeach

    <div class="relative min-w-0 basis-full sm:w-72 sm:basis-auto">
        <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
        <label for="search-{{ $name }}" class="sr-only">{{ $placeholder }}</label>
        <input type="search" id="search-{{ $name }}" name="{{ $name }}" value="{{ request($name) }}" maxlength="100"
            placeholder="{{ $placeholder }}" class="field-input py-2 pl-9">
    </div>

    {{ $slot }}

    <button type="submit" class="btn btn-secondary">Buscar</button>

    @if(collect([$name, ...$keep])->contains(fn ($f) => filled(request($f))))
        <a href="{{ url()->current() }}" class="btn btn-ghost">Limpiar</a>
    @endif
</form>
