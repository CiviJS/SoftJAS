{{--
    "Quién lo registró": iniciales + nombre (+ cuándo).
    <x-user-chip :name="$registro->creator->name" :when="$registro->created_at" verb="Registró" />
--}}
@props(['name', 'when' => null, 'verb' => null])

@php
    $parts = preg_split('/\s+/', trim((string) $name)) ?: [];
    $initials = mb_strtoupper(mb_substr($parts[0] ?? '?', 0, 1) . mb_substr($parts[1] ?? '', 0, 1));
    $isSystem = $name === 'Sistema';
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex min-w-0 items-center gap-1.5 text-xs text-slate-600']) }}
    @if($when) title="{{ $verb ? $verb . ' ' : '' }}{{ $name }} · {{ \Carbon\Carbon::parse($when)->format('d/m/Y H:i') }}" @endif>
    <span class="inline-flex size-5 shrink-0 items-center justify-center rounded-full text-[10px] font-semibold
        {{ $isSystem ? 'bg-slate-200 text-slate-600' : 'bg-brand-100 text-brand-800' }}" aria-hidden="true">{{ $isSystem ? 'S' : $initials }}</span>
    <span class="truncate">
        @if($verb)<span class="text-slate-500">{{ $verb }}</span>@endif
        <span class="font-medium text-slate-700">{{ $name }}</span>
        @if($when)<span class="text-slate-500">· {{ \Carbon\Carbon::parse($when)->locale('es')->diffForHumans() }}</span>@endif
    </span>
</span>
