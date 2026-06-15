@extends('layouts.app')

@section('title', 'Panel de Control General')
@section('header', 'Consolidado Operativo de Planta')

@section('content')
<div class="space-y-8">

    {{-- ═══════════════════ TARJETAS DE INDICADORES (KPIs) ═══════════════════ --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
        
        {{-- Materia Prima --}}
        <div class="bg-white rounded-xl border border-slate-200/80 p-6 shadow-sm hover:shadow-md transition-shadow duration-200">
            <div class="flex items-center justify-between">
                <div class="space-y-1">
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Materia Prima Total</p>
                    <h3 class="text-2xl font-black text-slate-900 tracking-tight">
                        {{ number_format($mpStats->total_kg ?? 0, 0, ',', '.') }} <span class="text-xs font-normal text-slate-500">KG</span>
                    </h3>
                    <p class="text-xs text-indigo-600 font-medium">
                        Equivalente a {{ number_format($mpStats->total_bultos ?? 0, 0, ',', '.') }} bultos
                    </p>
                </div>
                <div class="p-3 bg-indigo-50 border border-indigo-100 rounded-xl text-indigo-500">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                    </svg>
                </div>
            </div>
        </div>

        {{-- Producto Terminado --}}
        <div class="bg-white rounded-xl border border-slate-200/80 p-6 shadow-sm hover:shadow-md transition-shadow duration-200">
            <div class="flex items-center justify-between">
                <div class="space-y-1">
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Producto Terminado</p>
                    <h3 class="text-2xl font-black text-slate-900 tracking-tight">
                        {{ number_format($totalPtBultos, 0, ',', '.') }} <span class="text-xs font-normal text-slate-500">Bultos</span>
                    </h3>
                    <p class="text-xs text-slate-400">Listos en bodega de despacho</p>
                </div>
                <div class="p-3 bg-emerald-50 border border-emerald-100 rounded-xl text-emerald-600">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                    </svg>
                </div>
            </div>
        </div>

        {{-- Disponibilidad Planta --}}
        <div class="bg-white rounded-xl border border-slate-200/80 p-6 shadow-sm hover:shadow-md transition-shadow duration-200">
            <div class="flex items-center justify-between">
                <div class="space-y-1">
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Disponibilidad Planta</p>
                    <h3 class="text-2xl font-black text-slate-900 tracking-tight">{{ $plantAvailability }}%</h3>
                    <p class="text-xs text-emerald-600 font-medium">{{ $activeMachines }} de {{ $totalMachines }} máquinas activas</p>
                </div>
                <div class="p-3 bg-cyan-50 border border-cyan-100 rounded-xl text-cyan-600">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                </div>
            </div>
        </div>

        {{-- Movimientos Logísticos --}}
        <div class="bg-white rounded-xl border border-slate-200/80 p-6 shadow-sm hover:shadow-md transition-shadow duration-200">
            <div class="flex items-center justify-between">
                <div class="space-y-1">
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Movimientos (7D)</p>
                    <h3 class="text-2xl font-black text-slate-900 tracking-tight">{{ $recentMovementsCount }}</h3>
                    <p class="text-xs text-slate-400">Transacciones logísticas activas</p>
                </div>
                <div class="p-3 bg-amber-50 border border-amber-100 rounded-xl text-amber-600">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                    </svg>
                </div>
            </div>
        </div>
    </div>

    {{-- ═══════════════════ BLOQUE INTERMEDIO: ALERTAS Y MAQUINARIA ═══════════════════ --}}
    {{-- ═══════════════════ BLOQUE INTERMEDIO: ALERTAS Y MAQUINARIA ═══════════════════ --}}
    
    {{-- ALERTAS CRÍTICAS DE MANTENIMIENTO TÉCNICO (NUEVO BLOQUE) --}}
    @if($maquinasVencidas->isNotEmpty() || $maquinasProximas->isNotEmpty())
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            {{-- Mantenimientos Vencidos (Rojo) --}}
            @if($maquinasVencidas->isNotEmpty())
                <div class="bg-red-50 border border-red-200 rounded-xl p-5 shadow-sm">
                    <div class="flex items-center space-x-2 text-red-800 font-bold text-xs uppercase tracking-wider mb-3">
                        <span class="w-2 h-2 rounded-full bg-red-600 animate-ping"></span>
                        <span>Mantenimiento Vencido (Urgente)</span>
                    </div>
                    <div class="space-y-2">
                        @foreach($maquinasVencidas as $maquina)
                            <div class="flex justify-between items-center bg-white p-3 rounded-lg border border-red-100 shadow-2xs">
                                <div>
                                    <h4 class="text-xs font-black text-slate-900 uppercase tracking-tight">{{ $maquina->name }}</h4>
                                    <p class="text-[11px] text-slate-500">
                                        Último cambio: {{ $maquina->last_maintenance_at ? \Carbon\Carbon::parse($maquina->last_maintenance_at)->format('Y-m-d') : 'Nunca' }}
                                    </p>
                                </div>
                                <div class="text-right">
                                    <span class="text-xs font-bold text-red-600 font-data">
                                        @if($maquina->days_until_next_maintenance !== null)
                                            Hace {{ abs($maquina->days_until_next_maintenance) }} días
                                        @else
                                            Requiere revisión inicial
                                        @endif
                                    </span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Mantenimientos Próximos (Amarillo) --}}
            @if($maquinasProximas->isNotEmpty())
                <div class="bg-amber-50 border border-amber-200 rounded-xl p-5 shadow-sm">
                    <div class="flex items-center space-x-2 text-amber-800 font-bold text-xs uppercase tracking-wider mb-3">
                        <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                        <span>Mantenimientos Preventivos Próximos</span>
                    </div>
                    <div class="space-y-2">
                        @foreach($maquinasProximas as $maquina)
                            <div class="flex justify-between items-center bg-white p-3 rounded-lg border border-amber-100 shadow-2xs">
                                <div>
                                    <h4 class="text-xs font-black text-slate-900 uppercase tracking-tight">{{ $maquina->name }}</h4>
                                    <p class="text-[11px] text-slate-500">Frecuencia cada: {{ $maquina->maintenance_frequency_days }} días</p>
                                </div>
                                <div class="text-right">
                                    <span class="text-xs font-bold text-amber-600 font-data">
                                        En {{ $maquina->days_until_next_maintenance }} días
                                    </span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        {{-- Panel Izquierdo: Alertas de Reposición --}}
        <div class="bg-white rounded-xl shadow-sm border border-slate-200/80 p-6 lg:col-span-1 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-xs font-bold text-slate-800 uppercase tracking-widest">Alertas de Reposición</h2>
                    <span class="bg-red-50 text-red-700 text-[10px] px-2.5 py-0.5 rounded-full font-bold border border-red-100 animate-pulse uppercase tracking-wider">
                        {{ $criticalMaterials->count() }} Críticos
                    </span>
                </div>
                <p class="text-xs text-slate-500 mb-4">Materias primas que alcanzaron o bajaron del stock mínimo requerido.</p>
                
                <div class="space-y-3 max-h-64 overflow-y-auto pr-1">
                    @forelse($criticalMaterials as $material)
                        <div class="flex items-center justify-between p-3 bg-red-50/40 rounded-xl border border-red-100 transition hover:bg-red-50/70">
                            <div class="space-y-0.5">
                                <h4 class="text-xs font-bold text-slate-900 uppercase tracking-tight">{{ $material->name }}</h4>
                                <p class="text-[11px] text-slate-400 font-data">Mínimo: {{ $material->min_alert_bultos }} bultos</p>
                            </div>
                            <div class="text-right">
                                <span class="text-sm font-black text-red-600 font-data">{{ $material->stock_bultos }}</span>
                                <span class="text-[10px] text-slate-500 block font-medium">bultos</span>
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-12 text-slate-400 text-xs border border-dashed border-slate-200 rounded-xl bg-slate-50/50 flex flex-col items-center justify-center gap-2">
                            <svg class="w-6 h-6 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>Todos los niveles de materia prima están óptimos.</span>
                        </div>
                    @endforelse
                </div>
            </div>
            @if($criticalMaterials->isNotEmpty())
                <div class="mt-5 pt-4 border-t border-slate-100">
                    <a href="{{ route('raw-materials.index') }}" class="w-full block text-center bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold py-2.5 rounded-lg shadow-sm transition-all">
                        Gestionar Abastecimiento
                    </a>
                </div>
            @endif
        </div>

        {{-- Panel Derecho: Distribución de Carga de Máquinas --}}
        <div class="bg-white rounded-xl shadow-sm border border-slate-200/80 p-6 lg:col-span-2 flex flex-col justify-between">
            <div>
                <h2 class="text-xs font-bold text-slate-800 uppercase tracking-widest mb-4">Estado Operativo de Maquinaria</h2>
                
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
                    <div class="p-4 rounded-xl bg-emerald-50/60 border border-emerald-100 transition hover:bg-emerald-50">
                        <span class="text-[10px] font-bold text-emerald-700 uppercase tracking-wide">Activas</span>
                        <p class="text-2xl font-black text-emerald-900 font-data mt-0.5">{{ $activeMachines }}</p>
                        <span class="text-[11px] text-emerald-600 block mt-0.5">Produciendo en línea</span>
                    </div>
                    <div class="p-4 rounded-xl bg-amber-50/60 border border-amber-100 transition hover:bg-amber-50">
                        <span class="text-[10px] font-bold text-amber-700 uppercase tracking-wide">En Soporte</span>
                        <p class="text-2xl font-black text-amber-900 font-data mt-0.5">{{ $maintenanceMachines }}</p>
                        <span class="text-[11px] text-amber-600 block mt-0.5">Técnicos interviniendo</span>
                    </div>
                    <div class="p-4 rounded-xl bg-red-50/60 border border-red-100 transition hover:bg-red-50">
                        <span class="text-[10px] font-bold text-red-700 uppercase tracking-wide">Inactivas</span>
                        <p class="text-2xl font-black text-red-900 font-data mt-0.5">{{ $inactiveMachines }}</p>
                        <span class="text-[11px] text-red-600 block mt-0.5">Fuera de servicio</span>
                    </div>
                </div>
            </div>

            <div class="space-y-3">
                <h3 class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Distribución de Carga</h3>
                <div class="w-full bg-slate-100 rounded-full h-3.5 flex overflow-hidden shadow-inner border border-slate-200/50">
                    <div class="bg-emerald-500 h-full transition-all duration-500" style="width: {{ $totalMachines > 0 ? ($activeMachines / $totalMachines) * 100 : 0 }}%" title="Activas"></div>
                    <div class="bg-amber-400 h-full transition-all duration-500" style="width: {{ $totalMachines > 0 ? ($maintenanceMachines / $totalMachines) * 100 : 0 }}%" title="Mantenimiento"></div>
                    <div class="bg-red-500 h-full transition-all duration-500" style="width: {{ $totalMachines > 0 ? ($inactiveMachines / $totalMachines) * 100 : 0 }}%" title="Inactivas"></div>
                </div>
                <div class="flex items-center space-x-4 text-[11px] text-slate-500 justify-end font-medium">
                    <span class="flex items-center"><span class="w-2 h-2 rounded-full bg-emerald-500 mr-1.5"></span> Activas</span>
                    <span class="flex items-center"><span class="w-2 h-2 rounded-full bg-amber-400 mr-1.5"></span> Mantenimiento</span>
                    <span class="flex items-center"><span class="w-2 h-2 rounded-full bg-red-500 mr-1.5"></span> Inactivas</span>
                </div>
            </div>
        </div>

    </div>

        {{-- Panel Derecho: Distribución de Carga de Máquinas --}}
        <div class="bg-white rounded-xl shadow-sm border border-slate-200/80 p-6 lg:col-span-2 flex flex-col justify-between">
            <div>
                <h2 class="text-xs font-bold text-slate-800 uppercase tracking-widest mb-4">Estado Operativo de Maquinaria</h2>
                
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
                    <div class="p-4 rounded-xl bg-emerald-50/60 border border-emerald-100 transition hover:bg-emerald-50">
                        <span class="text-[10px] font-bold text-emerald-700 uppercase tracking-wide">Activas</span>
                        <p class="text-2xl font-black text-emerald-900 font-data mt-0.5">{{ $activeMachines }}</p>
                        <span class="text-[11px] text-emerald-600 block mt-0.5">Produciendo en línea</span>
                    </div>
                    <div class="p-4 rounded-xl bg-amber-50/60 border border-amber-100 transition hover:bg-amber-50">
                        <span class="text-[10px] font-bold text-amber-700 uppercase tracking-wide">En Soporte</span>
                        <p class="text-2xl font-black text-amber-900 font-data mt-0.5">{{ $maintenanceMachines }}</p>
                        <span class="text-[11px] text-amber-600 block mt-0.5">Técnicos interviniendo</span>
                    </div>
                    <div class="p-4 rounded-xl bg-red-50/60 border border-red-100 transition hover:bg-red-50">
                        <span class="text-[10px] font-bold text-red-700 uppercase tracking-wide">Inactivas</span>
                        <p class="text-2xl font-black text-red-900 font-data mt-0.5">{{ $inactiveMachines }}</p>
                        <span class="text-[11px] text-red-600 block mt-0.5">Fuera de servicio</span>
                    </div>
                </div>
            </div>

            <div class="space-y-3">
                <h3 class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Distribución de Carga</h3>
                <div class="w-full bg-slate-100 rounded-full h-3.5 flex overflow-hidden shadow-inner border border-slate-200/50">
                    <div class="bg-emerald-500 h-full transition-all duration-500" style="width: {{ $totalMachines > 0 ? ($activeMachines / $totalMachines) * 100 : 0 }}%" title="Activas"></div>
                    <div class="bg-amber-400 h-full transition-all duration-500" style="width: {{ $totalMachines > 0 ? ($maintenanceMachines / $totalMachines) * 100 : 0 }}%" title="Mantenimiento"></div>
                    <div class="bg-red-500 h-full transition-all duration-500" style="width: {{ $totalMachines > 0 ? ($inactiveMachines / $totalMachines) * 100 : 0 }}%" title="Inactivas"></div>
                </div>
                <div class="flex items-center space-x-4 text-[11px] text-slate-500 justify-end font-medium">
                    <span class="flex items-center"><span class="w-2 h-2 rounded-full bg-emerald-500 mr-1.5"></span> Activas</span>
                    <span class="flex items-center"><span class="w-2 h-2 rounded-full bg-amber-400 mr-1.5"></span> Mantenimiento</span>
                    <span class="flex items-center"><span class="w-2 h-2 rounded-full bg-red-500 mr-1.5"></span> Inactivas</span>
                </div>
            </div>
        </div>

    </div>

    {{-- ═══════════════════ TABLA: HISTORIAL DE INTERVENCIONES TÉCNICAS ═══════════════════ --}}
    <div class="bg-white rounded-xl shadow-sm border border-slate-200/80 overflow-hidden">
        <div class="p-6 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h2 class="text-xs font-bold text-slate-800 uppercase tracking-widest">Historial de Intervenciones Recientes</h2>
                <p class="text-xs text-slate-500 mt-0.5">Control y trazabilidad de las últimas hojas de vida aplicadas</p>
            </div>
            <a href="{{ route('maintenances.index') }}" class="text-xs font-bold text-indigo-600 hover:text-indigo-800 transition-colors inline-flex items-center gap-1.5">
                <span>Ver historial completo</span>
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                </svg>
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead class="bg-slate-50 text-slate-400 text-[10px] uppercase tracking-widest border-b border-slate-200/60">
                    <tr>
                        <th class="px-6 py-3.5 font-bold">Fecha</th>
                        <th class="px-6 py-3.5 font-bold">Equipo / Máquina</th>
                        <th class="px-6 py-3.5 font-bold">Tipo de Soporte</th>
                        <th class="px-6 py-3.5 font-bold">Descripción Técnica</th>
                        <th class="px-6 py-3.5 font-bold">Responsable</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs text-slate-700">
                    @forelse($recentMaintenances as $maintenance)
                        <tr class="hover:bg-slate-50/40 transition-colors">
                            <td class="px-6 py-4 whitespace-nowrap font-data text-slate-500">
                                {{ \Carbon\Carbon::parse($maintenance->maintenance_date)->format('Y-m-d') }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap font-bold text-slate-900 uppercase">
                                {{ $maintenance->machine->name }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @if($maintenance->type === 'Preventivo')
                                    <span class="bg-blue-50 text-blue-700 px-2.5 py-0.5 rounded-md text-[11px] font-bold border border-blue-100">Preventivo</span>
                                @elseif($maintenance->type === 'Correctivo')
                                    <span class="bg-red-50 text-red-700 px-2.5 py-0.5 rounded-md text-[11px] font-bold border border-red-100 animate-pulse">Correctivo</span>
                                @else
                                    <span class="bg-slate-100 text-slate-700 px-2.5 py-0.5 rounded-md text-[11px] font-bold border border-slate-200">{{ $maintenance->type }}</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-slate-600 max-w-xs truncate font-medium">
                                {{ $maintenance->description }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-slate-500 font-data font-medium">
                                {{ $maintenance->responsible ?? 'No asignado' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-slate-400 font-medium">
                                <div class="flex flex-col items-center justify-center gap-2 py-4">
                                    <svg class="w-6 h-6 text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                    </svg>
                                    <span>No se registran actividades de mantenimiento en el sistema.</span>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection