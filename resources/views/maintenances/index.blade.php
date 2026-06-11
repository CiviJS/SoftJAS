@extends('layouts.app')

@section('title', 'Historial de Mantenimientos')
@section('header', 'Hojas de Vida - Maquinaria')

@section('content')

{{-- ─── Encabezado de la Vista ─────────────────────────────────────── --}}
<div class="flex items-start justify-between mb-6">
    <div>
        <h2 class="text-xl font-semibold text-slate-800">Bitácora de Soporte Técnico</h2>
        <p class="text-sm text-slate-500 mt-0.5">Historial completo de reparaciones, calibraciones y mantenimientos</p>
    </div>
    <a href="{{ route('maintenances.create') }}"
       class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-semibold text-white bg-indigo-600 rounded-xl hover:bg-indigo-700 active:scale-95 transition-all shadow-md shadow-indigo-500/20 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M11 4a2 2 0 114 0v1a1 1 0 001 1h3a1 1 0 011 1v3a1 1 0 01-1 1h-1a2 2 0 100 4h1a1 1 0 011 1v3a1 1 0 01-1 1h-3a1 1 0 01-1-1v-1a2 2 0 10-4 0v1a1 1 0 01-1 1H7a1 1 0 01-1-1v-3a1 1 0 00-1-1H4a2 2 0 110-4h1a1 1 0 001-1V7a1 1 0 011-1h3a1 1 0 001-1V4z" />
        </svg>
        Registrar Intervención
    </a>
</div>

{{-- ─── Contenedor Principal de la Tabla ────────────────────────────── --}}
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse bg-white">
            <thead class="bg-slate-50/75 text-slate-500 text-xs font-semibold uppercase tracking-wider border-b border-slate-200">
                <tr>
                    <th class="px-6 py-4">Fecha</th>
                    <th class="px-6 py-4">Máquina</th>
                    <th class="px-6 py-4">Tipo</th>
                    <th class="px-6 py-4">Descripción del Trabajo</th>
                    <th class="px-6 py-4">Responsable</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-sm">
                @forelse($maintenances as $item)
                    <tr class="hover:bg-slate-50/50 transition-colors duration-150">
                        {{-- Fecha formateada con font-data --}}
                        <td class="px-6 py-4 whitespace-nowrap font-data text-xs text-slate-600">
                            {{ \Carbon\Carbon::parse($item->maintenance_date)->format('Y-m-d') }}
                        </td>
                        {{-- Nombre de la máquina destacado --}}
                        <td class="px-6 py-4 whitespace-nowrap text-slate-800 font-bold uppercase tracking-tight">
                            {{ $item->machine->name }}
                        </td>
                        {{-- Badge de tipo con estética estilizada --}}
                        <td class="px-6 py-4 whitespace-nowrap">
                            @if($item->type === 'Preventivo')
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-200/70">
                                    <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span>
                                    Preventivo
                                </span>
                            @elseif($item->type === 'Correctivo')
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200/70">
                                    <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                    Correctivo
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold bg-slate-50 text-slate-700 border border-slate-200">
                                    {{ $item->type }}
                                </span>
                            @endif
                        </td>
                        {{-- Descripción con control de ancho --}}
                        <td class="px-6 py-4 text-slate-600 max-w-md break-words leading-relaxed">
                            {{ $item->description }}
                        </td>
                        {{-- Responsable --}}
                        <td class="px-6 py-4 whitespace-nowrap text-slate-500 font-medium">
                            {{ $item->responsible ?? 'No asignado' }}
                        </td>
                    </tr>
                @empty
                    {{-- Estado vacío alineado con el diseño de Maquinaria --}}
                    <tr>
                        <td colspan="5" class="px-6 py-16">
                            <div class="flex flex-col items-center gap-3">
                                <div class="w-14 h-14 rounded-2xl bg-slate-100 flex items-center justify-center">
                                    <svg class="w-7 h-7 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.4">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                                    </svg>
                                </div>
                                <div class="text-center">
                                    <p class="text-sm font-medium text-slate-500">Sin mantenimientos registrados</p>
                                    <p class="text-xs text-slate-400 mt-0.5">Las intervenciones técnicas en los equipos aparecerán en esta tabla.</p>
                                </div>
                                <a href="{{ route('maintenances.create') }}"
                                   class="mt-1 inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold text-indigo-600 bg-indigo-50 border border-indigo-200 rounded-lg hover:bg-indigo-100 transition-all">
                                    Registrar primer mantenimiento
                                </a>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- ─── Paginador Estilizado e Integrado ────────────────────────────── --}}
@if(method_exists($maintenances, 'hasPages') && $maintenances->hasPages())
    <div class="mt-5 bg-white border border-slate-200 rounded-2xl p-4 shadow-sm flex flex-col sm:flex-row items-center justify-between gap-4">
        
        {{-- Info de registros --}}
        <div class="text-xs text-slate-500 font-data">
            Mostrando <span class="font-semibold text-slate-700">{{ $maintenances->firstItem() }}</span> 
            al <span class="font-semibold text-slate-700">{{ $maintenances->lastItem() }}</span> 
            de <span class="font-semibold text-slate-700">{{ $maintenances->total() }}</span> registros
        </div>

        {{-- Contenedor de flechas y números --}}
        <div class="flex items-center backend-pagination">
            {{ $maintenances->links('pagination::tailwind') }}
        </div>
    </div>
@endif

@endsection