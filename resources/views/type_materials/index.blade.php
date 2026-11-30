@extends('layouts.app')

@section('title', 'Clasificaciones de Materiales')
@section('header', 'Configuración del Sistema')

@section('content')
@php
    $isEditing = isset($typeMaterial);
    $formAction = $isEditing ? route('type-materials.update', $typeMaterial) : route('type-materials.store');
@endphp

    <x-page-header title="Clasificación de materiales e insumos"
        subtitle="Tipos del catálogo (resinas, lubricantes, empaques…). Los lubricantes se ofrecen en el registro de cambios de aceite.">
        <x-back-link :href="route('raw-materials.index')" />
    </x-page-header>

    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-3">

        {{-- Formulario crear / editar --}}
        <section class="panel lg:sticky lg:top-20" aria-labelledby="type-form-title">
            <div class="panel-header {{ $isEditing ? 'bg-warn-50' : '' }}">
                <h3 id="type-form-title" class="panel-title">{{ $isEditing ? 'Editar: ' . $typeMaterial->name : 'Nueva clasificación' }}</h3>
            </div>

            <form action="{{ $formAction }}" method="POST" class="panel-body">
                @csrf
                @if($isEditing)
                    @method('PUT')
                @endif

                <div>
                    <label for="name" class="field-label">Nombre <span class="field-required" aria-hidden="true">*</span></label>
                    <input type="text" name="name" id="name" required maxlength="100"
                        value="{{ old('name', $isEditing ? $typeMaterial->name : '') }}"
                        placeholder="Ej: Lubricantes, Filtros" class="field-input"
                        @if($isEditing) autofocus @endif
                        @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                    <x-field-error name="name" />
                </div>

                <div>
                    <label for="description" class="field-label">Descripción <span class="field-optional">Opcional</span></label>
                    <textarea name="description" id="description" rows="3" maxlength="255"
                        placeholder="Para qué se usa en planta o cómo se recibe"
                        class="field-input resize-y"
                        @error('description') aria-invalid="true" aria-describedby="description-error" @enderror>{{ old('description', $isEditing ? $typeMaterial->description : '') }}</textarea>
                    <x-field-error name="description" />
                </div>

                <div class="flex items-center justify-end gap-2 pt-1">
                    @if($isEditing)
                        <a href="{{ route('type-materials.index') }}" class="btn btn-ghost">Cancelar</a>
                    @endif
                    <button type="submit" class="btn btn-primary">{{ $isEditing ? 'Guardar cambios' : 'Crear clasificación' }}</button>
                </div>
            </form>
        </section>

        <div class="space-y-6 lg:col-span-2">

            {{-- Activas --}}
            <section class="panel overflow-hidden" aria-labelledby="active-types-title">
                <div class="panel-header">
                    <h3 id="active-types-title" class="panel-title">Clasificaciones activas</h3>
                    <span class="text-sm text-slate-600 tabular">{{ $types->count() }}</span>
                </div>

                @if($types->isEmpty())
                    <p class="px-6 py-10 text-center text-sm text-slate-600">Aún no hay clasificaciones. Crea la primera con el formulario.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-slate-50 text-xs text-slate-600">
                                <tr>
                                    <th scope="col" class="px-5 py-3 font-medium sm:px-6">Clasificación</th>
                                    <th scope="col" class="hidden px-5 py-3 font-medium md:table-cell">Descripción</th>
                                    <th scope="col" class="px-5 py-3 text-right font-medium">Materiales</th>
                                    <th scope="col" class="px-5 py-3 text-right font-medium sm:px-6"><span class="sr-only">Acciones</span></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($types as $type)
                                    <tr class="{{ $isEditing && $typeMaterial->id === $type->id ? 'bg-warn-50/60' : 'hover:bg-slate-50/70' }}">
                                        <td class="px-5 py-3 sm:px-6">
                                            <p class="font-medium text-slate-900">{{ $type->name }}</p>
                                            <p class="font-data text-xs text-slate-500">{{ $type->slug }}</p>
                                        </td>
                                        <td class="hidden max-w-xs px-5 py-3 text-slate-600 md:table-cell">
                                            <p class="truncate" title="{{ $type->description }}">{{ $type->description ?: '—' }}</p>
                                        </td>
                                        <td class="px-5 py-3 text-right text-slate-700 tabular">{{ $type->raw_materials_count }}</td>
                                        <td class="px-5 py-3 sm:px-6">
                                            <div class="flex items-center justify-end gap-1">
                                                <a href="{{ route('type-materials.edit', $type) }}" class="btn-icon" aria-label="Editar {{ $type->name }}" title="Editar">
                                                    <svg class="size-4" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                                    </svg>
                                                </a>
                                                <form action="{{ route('type-materials.destroy', $type) }}" method="POST"
                                                    data-confirm="¿Enviar «{{ $type->name }}» a la papelera?">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn-icon hover:bg-danger-50 hover:text-danger-700"
                                                        aria-label="Enviar {{ $type->name }} a la papelera"
                                                        title="{{ $type->raw_materials_count > 0 ? 'Tiene materiales asociados: no se puede eliminar' : 'Enviar a la papelera' }}"
                                                        @disabled($type->raw_materials_count > 0)>
                                                        <svg class="size-4" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                        </svg>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            {{-- Papelera --}}
            @if($trashedTypes->isNotEmpty())
                <section class="rounded-xl border border-dashed border-slate-300 bg-slate-50" aria-labelledby="trash-title">
                    <div class="flex items-center justify-between border-b border-slate-200 px-5 py-3.5 sm:px-6">
                        <h3 id="trash-title" class="text-sm font-semibold text-slate-700">Papelera</h3>
                        <span class="text-sm text-slate-600 tabular">{{ $trashedTypes->count() }}</span>
                    </div>
                    <ul class="divide-y divide-slate-200">
                        @foreach($trashedTypes as $trashed)
                            <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-3 sm:px-6">
                                <div>
                                    <p class="text-sm font-medium text-slate-600 line-through">{{ $trashed->name }}</p>
                                    <p class="text-xs text-slate-500">Eliminada {{ $trashed->deleted_at->diffForHumans() }}</p>
                                </div>
                                <div class="flex items-center gap-2">
                                    <form action="{{ route('type-materials.restore', $trashed->id) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-secondary btn-sm">Restaurar</button>
                                    </form>
                                    <form action="{{ route('type-materials.force-delete', $trashed->id) }}" method="POST"
                                        data-confirm="¿Eliminar «{{ $trashed->name }}» definitivamente? Esta acción no se puede deshacer.">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-ghost btn-sm text-danger-700 hover:bg-danger-50">Eliminar definitivamente</button>
                                    </form>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>
    </div>

@endsection
