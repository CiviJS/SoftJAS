{{-- Insignia del tipo de mantenimiento. Uso: @include('maintenances.partials.type-badge', ['type' => $m->type]) --}}
@php
    $typeBadge = [
        'Preventivo' => ['badge-info', 'Preventivo'],
        'Correctivo' => ['badge-danger', 'Correctivo'],
        'Calibracion' => ['badge-brand', 'Calibración'],
        'Otro' => ['badge-neutral', 'Otro'],
    ][$type] ?? ['badge-neutral', $type ?? 'Sin tipo'];
@endphp
<span class="badge {{ $typeBadge[0] }}">{{ $typeBadge[1] }}</span>
