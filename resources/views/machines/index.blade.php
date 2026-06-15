@extends('layouts.app')

@section('title', 'Control de Maquinaria')
@section('header', 'Infraestructura de Planta')

@section('content')

{{-- ─── Encabezado ──────────────────────────────────────────────────── --}}
<div class="flex items-start justify-between mb-6">
    <div>
        <h2 class="text-xl font-semibold text-slate-800">Monitoreo de Equipos</h2>
        <p class="text-sm text-slate-500 mt-0.5">Estado operativo y especificaciones de extrusión</p>
    </div>
    <a href="{{ route('machines.create') }}"
       class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-semibold text-white bg-indigo-600 rounded-xl hover:bg-indigo-700 active:scale-95 transition-all shadow-md shadow-indigo-500/20 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
        </svg>
        Registrar Máquina
    </a>
</div>

{{-- ─── Grid de tarjetas ────────────────────────────────────────────── --}}
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
    @forelse($machines as $machine)

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm flex flex-col overflow-hidden hover:shadow-md hover:border-slate-300 transition-all duration-200">

            {{-- Cabecera de tarjeta --}}
            <div class="px-5 pt-5 pb-4">
                <div class="flex items-start justify-between gap-3 mb-4">
                    <div class="min-w-0">
                        <p class="text-xs font-data text-slate-400 mb-0.5 truncate">
                            {{ $machine->model ?? 'Modelo no especificado' }}
                        </p>
                        <h3 class="text-base font-bold text-slate-800 uppercase tracking-tight truncate">
                            {{ $machine->name }}
                        </h3>
                    </div>

                    {{-- Badge de estado operativo --}}
                    @if($machine->status === 'activa')
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200/70 flex-shrink-0">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                            Activa
                        </span>
                    @elseif($machine->status === 'mantenimiento')
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200/70 flex-shrink-0">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                            Mantenimiento
                        </span>
                    @elseif($machine->status === 'inactiva')
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200/70 flex-shrink-0">
                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                            Inactiva
                        </span>
                    @endif
                </div>

                {{-- Especificaciones técnicas y Semáforo de Control --}}
                <div class="bg-slate-50 rounded-xl border border-slate-100 px-4 py-3 space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-xs text-slate-500">Diámetro de Husillo</span>
                        <span class="text-xs font-semibold font-data text-slate-800">
                            {{ $machine->screw_diameter_mm ? $machine->screw_diameter_mm . ' mm' : '—' }}
                        </span>
                    </div>
                    
                    <div class="w-full h-px bg-slate-200/70"></div>
                    
                    <div class="flex items-center justify-between">
                        <span class="text-xs text-slate-500">Relación L/D</span>
                        <span class="text-xs font-semibold font-data text-slate-800">
                            {{ $machine->screw_ratio ?? '—' }}
                        </span>
                    </div>

                    {{-- Alerta de mantenimiento general --}}
                    <div class="w-full h-px bg-slate-200/70"></div>
                    
                    <div class="flex items-center justify-between">
                        <span class="text-xs text-slate-500">Próximo Soporte</span>
                        @if($machine->maintenance_status === 'vencido')
                            <span class="text-xs font-bold text-red-600 bg-red-50 border border-red-100 px-2 py-0.5 rounded-md font-data animate-pulse">
                                @if($machine->days_until_next_maintenance !== null)
                                    Vencido ({{ abs($machine->days_until_next_maintenance) }}d)
                                @else
                                    Revisión Inicial
                                @endif
                            </span>
                        @elseif($machine->maintenance_status === 'proximo')
                            <span class="text-xs font-bold text-amber-600 bg-amber-50 border border-amber-100 px-2 py-0.5 rounded-md font-data">
                                En {{ $machine->days_until_next_maintenance }} días
                            </span>
                        @elseif($machine->maintenance_status === 'al_dia')
                            <span class="text-xs font-bold text-emerald-600 bg-emerald-50 border border-emerald-100 px-2 py-0.5 rounded-md font-data">
                                Al día ({{ $machine->days_until_next_maintenance }}d)
                            </span>
                        @else
                            <span class="text-xs font-bold text-slate-500 bg-slate-100 border border-slate-200 px-2 py-0.5 rounded-md font-data">
                                Config. Pendiente
                            </span>
                        @endif
                    </div>
                    
                    {{-- Métrica: Control del cambio de aceite (Sincronizado con el modelo nuevo) --}}
                    <div class="w-full h-px bg-slate-200/70"></div>

                    <div class="flex items-center justify-between">
                        <span class="text-xs text-slate-500">Próximo cambio de aceite</span>
                        @if($machine->oil_status === 'vencido')
                            <span class="text-xs font-bold text-red-600 bg-red-50 border border-red-100 px-2 py-0.5 rounded-md font-data animate-pulse">
                                @if($machine->days_until_change_oil !== null)
                                    Vencido ({{ abs($machine->days_until_change_oil) }}d)
                                @else
                                    Revisión Inicial
                                @endif
                            </span>
                        @elseif($machine->oil_status === 'proximo')
                            <span class="text-xs font-bold text-amber-600 bg-amber-50 border border-amber-100 px-2 py-0.5 rounded-md font-data">
                                En {{ $machine->days_until_change_oil }} días
                            </span>
                        @elseif($machine->oil_status === 'al_dia')
                            <span class="text-xs font-bold text-emerald-600 bg-emerald-50 border border-emerald-100 px-2 py-0.5 rounded-md font-data">
                                Al día ({{ $machine->days_until_change_oil }}d)
                            </span>
                        @else
                            <span class="text-xs font-bold text-slate-500 bg-slate-100 border border-slate-200 px-2 py-0.5 rounded-md font-data">
                                No aplica
                            </span>
                        @endif
                    </div>
                </div>

                {{-- Acciones editar / eliminar --}}
                <div class="flex items-center gap-2 mt-4">
                    <a href="{{ route('machines.edit', $machine->id) }}"
                       class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2 text-xs font-semibold text-slate-600 bg-slate-50 border border-slate-200 rounded-lg hover:bg-slate-100 hover:border-slate-300 transition-all">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                        </svg>
                        Editar
                    </a>
                    <form action="{{ route('machines.destroy', $machine->id) }}" method="POST"
                          onsubmit="return confirm('¿Está completamente seguro de eliminar esta máquina? Esta acción no se puede deshacer.');"
                          class="flex-1">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                            class="w-full inline-flex items-center justify-center gap-1.5 px-3 py-2 text-xs font-semibold text-rose-600 bg-rose-50 border border-rose-200/70 rounded-lg hover:bg-rose-100 hover:border-rose-300 transition-all">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                            </svg>
                            Eliminar
                        </button>
                    </form>
                </div>
            </div>

            {{-- Footer: cambio de estado rápido --}}
            <div class="mt-auto px-5 py-3.5 border-t border-slate-100 bg-slate-50/60">
                <form action="{{ route('machines.status', $machine->id) }}" method="POST"
                      class="flex items-center justify-between gap-3">
                    @csrf
                    @method('PATCH')
                    <label for="status_{{ $machine->id }}" class="text-xs font-semibold text-slate-500 whitespace-nowrap">
                        Cambiar estado
                    </label>
                    <select name="status" id="status_{{ $machine->id }}" onchange="this.form.submit()"
                        class="flex-1 px-2.5 py-1.5 text-xs bg-white border border-slate-200 rounded-lg text-slate-700 font-medium focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 transition-all cursor-pointer">
                        <option value="activa"         {{ $machine->status === 'activa'         ? 'selected' : '' }}>Activa</option>
                        <option value="mantenimiento"  {{ $machine->status === 'mantenimiento'  ? 'selected' : '' }}>Mantenimiento</option>
                        <option value="inactiva"       {{ $machine->status === 'inactiva'       ? 'selected' : '' }}>Inactiva</option>
                    </select>
                </form>
            </div>

        </div>

    @empty
        <div class="col-span-full py-16 flex flex-col items-center gap-3">
            <div class="w-14 h-14 rounded-2xl bg-slate-100 flex items-center justify-center">
                <svg class="w-7 h-7 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.4">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
            </div>
            <div class="text-center">
                <p class="text-sm font-medium text-slate-500">Sin equipos registrados</p>
                <p class="text-xs text-slate-400 mt-0.5">La maquinaria de planta aparecerá aquí.</p>
            </div>
            <a href="{{ route('machines.create') }}"
               class="mt-1 inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold text-indigo-600 bg-indigo-50 border border-indigo-200 rounded-lg hover:bg-indigo-100 transition-all">
                Registrar primera máquina
            </a>
        </div>
    @endforelse
</div>


@endsection