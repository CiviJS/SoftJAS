{{-- Botón "Volver" a un listado. <x-back-link :href="route('...')" /> --}}
@props(['href'])

<a href="{{ $href }}" {{ $attributes->merge(['class' => 'btn btn-secondary']) }}>
    <svg class="size-4" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
        <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
    </svg>
    Volver
</a>
