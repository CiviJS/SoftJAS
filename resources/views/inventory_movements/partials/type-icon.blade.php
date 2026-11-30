{{--
    Ícono del tipo de movimiento dentro de un recuadro de color.
    Entradas: flecha hacia dentro (verde). Salidas: flecha hacia fuera (ámbar).
    Desecho: papelera (rojo). Mantenimiento: llave (azul). Despacho: camión. Producción: fábrica.
    Variables: $type, $annulled (bool, opcional), $size ('sm'|'md')
--}}
@php
    $iconMeta = [
        'entrada_mp' => ['arrow-in', 'bg-ok-50 text-ok-700 ring-ok-200'],
        'entrada_pt' => ['factory', 'bg-ok-50 text-ok-700 ring-ok-200'],
        'salida_mp' => ['arrow-out', 'bg-warn-50 text-warn-800 ring-warn-200'],
        'salida_pt' => ['truck', 'bg-warn-50 text-warn-800 ring-warn-200'],
        'salida_mantenimiento' => ['wrench', 'bg-info-50 text-info-800 ring-info-200'],
        'desecho_mp' => ['trash', 'bg-danger-50 text-danger-700 ring-danger-200'],
    ][$type] ?? ['list', 'bg-slate-50 text-slate-600 ring-slate-200'];

    if ($annulled ?? false) {
        $iconMeta[1] = 'bg-slate-100 text-slate-400 ring-slate-200';
    }
    $box = ($size ?? 'md') === 'sm' ? 'size-8' : 'size-10';
@endphp
<span class="inline-flex {{ $box }} shrink-0 items-center justify-center rounded-lg ring-1 ring-inset {{ $iconMeta[1] }}">
    <x-icon :name="$iconMeta[0]" class="{{ ($size ?? 'md') === 'sm' ? 'size-4' : 'size-5' }}" />
</span>
