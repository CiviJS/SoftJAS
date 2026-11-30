@extends('layouts.app')

@section('title', 'Editar ' . $machine->name)
@section('header', 'Control de Maquinaria')

@section('content')
<div class="mx-auto max-w-3xl">

    <x-page-header :title="$machine->name" :subtitle="'Registrada por ' . $machine->creator->name . ' el ' . $machine->created_at?->format('d/m/Y') . '. Especificaciones, plan de mantenimiento y hoja de vida.'">
        <a href="{{ route('maintenances.create', ['machine' => $machine->id]) }}" class="btn btn-secondary">Registrar intervención</a>
        <x-back-link :href="route('machines.index')" />
    </x-page-header>

    <form action="{{ route('machines.update', $machine) }}" method="POST" enctype="multipart/form-data" class="space-y-5">
        @csrf
        @method('PUT')

        @include('machines.partials.form-fields', ['machine' => $machine])

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-between">
            <a href="{{ route('machines.index') }}" class="btn btn-ghost">Cancelar</a>
            <button type="submit" class="btn btn-primary">Guardar cambios</button>
        </div>
    </form>

    {{-- ─── Hoja de vida ─── --}}
    <section class="panel mt-8 overflow-hidden" aria-labelledby="log-title">
        <div class="panel-header">
            <h3 id="log-title" class="panel-title">Hoja de vida</h3>
            <span class="text-sm text-slate-600 tabular">{{ $maintenances->total() }} {{ $maintenances->total() === 1 ? 'intervención' : 'intervenciones' }}</span>
        </div>

        @if($maintenances->isEmpty())
            <p class="px-6 py-10 text-center text-sm text-slate-600">Este equipo aún no tiene intervenciones registradas.</p>
        @else
            <ol class="divide-y divide-slate-100">
                @foreach($maintenances as $item)
                    <li class="px-5 py-4 sm:px-6">
                        <div class="flex flex-wrap items-center gap-2">
                            <time datetime="{{ \Carbon\Carbon::parse($item->maintenance_date)->toDateString() }}" class="text-sm font-medium text-slate-900 tabular">
                                {{ \Carbon\Carbon::parse($item->maintenance_date)->format('d/m/Y') }}
                            </time>
                            @include('maintenances.partials.type-badge', ['type' => $item->type])
                            @foreach($item->rawMaterials as $oil)
                                <span class="badge badge-neutral">Aceite: {{ $oil->name }} × {{ $oil->pivot->cantidad_usada }}</span>
                            @endforeach
                            <span class="ml-auto text-sm text-slate-600">Técnico: {{ $item->responsible ?? 'Sin responsable' }}</span>
                        </div>
                        <p class="mt-1.5 text-sm text-slate-700">{{ $item->description }}</p>
                        <x-user-chip class="mt-2" :name="$item->creator->name" :when="$item->created_at" verb="Registró" />
                    </li>
                @endforeach
            </ol>
            @if($maintenances->hasPages())
                <div class="border-t border-slate-100 px-5 py-3 sm:px-6">{{ $maintenances->links() }}</div>
            @endif
        @endif
    </section>

    {{-- ─── Zona de peligro ─── --}}
    <section class="mt-6 flex flex-col gap-3 rounded-xl border border-danger-200 bg-white p-5 sm:flex-row sm:items-center sm:justify-between" aria-labelledby="danger-title">
        <div>
            <h3 id="danger-title" class="text-sm font-semibold text-slate-900">Retirar equipo</h3>
            <p class="mt-0.5 text-sm text-slate-600">Deja de aparecer en la planta. Su hoja de vida se conserva.</p>
        </div>
        <form action="{{ route('machines.destroy', $machine) }}" method="POST"
            data-confirm="¿Retirar «{{ $machine->name }}» del sistema?">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-danger">Retirar máquina</button>
        </form>
    </section>
</div>
@endsection
