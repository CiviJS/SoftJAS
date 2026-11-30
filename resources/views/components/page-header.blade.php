{{--
    Encabezado estándar de página.
    <x-page-header title="..." subtitle="...">  (slot opcional = acciones / botones)
--}}
@props(['title', 'subtitle' => null])

<div {{ $attributes->merge(['class' => 'page-header']) }}>
    <div class="min-w-0">
        <h2 class="page-title">{{ $title }}</h2>
        @if($subtitle)
            <p class="page-subtitle">{{ $subtitle }}</p>
        @endif
    </div>
    @if(trim($slot) !== '')
        <div class="page-actions">{{ $slot }}</div>
    @endif
</div>
