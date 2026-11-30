{{--
    Semáforo de vencimiento. Variables: $status (vencido|proximo|al_dia|configuracion_pendiente), $days (int|null)
--}}
@switch($status)
    @case('vencido')
        <span class="badge badge-danger tabular">
            <span class="dot bg-danger-500"></span>
            {{ $days !== null ? 'Vencido hace ' . abs($days) . ' d' : 'Sin registro' }}
        </span>
        @break
    @case('proximo')
        <span class="badge badge-warn tabular"><span class="dot bg-warn-500"></span>En {{ $days }} d</span>
        @break
    @case('al_dia')
        <span class="badge badge-ok tabular"><span class="dot bg-ok-500"></span>En {{ $days }} d</span>
        @break
    @default
        <span class="badge badge-neutral">Sin configurar</span>
@endswitch
