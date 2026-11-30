@extends('layouts.app')

@section('title', 'Productos Terminados')
@section('header', 'Bodega de Producto Terminado')

@section('content')

    <x-page-header title="Producto terminado"
        subtitle="Bultos listos para despacho por referencia.">
        @can('manage-catalog')
            <a href="{{ route('products.create') }}" class="btn btn-secondary"><x-icon name="plus" /> Nueva referencia</a>
        @endcan
        <a href="{{ route('inventory.movements.create', ['tipo' => 'entrada_pt']) }}" class="btn btn-primary"><x-icon name="factory" /> Registrar producción</a>
    </x-page-header>

    {{-- Resumen --}}
    <dl class="mb-5 grid grid-cols-3 gap-3">
        <div class="panel px-4 py-3">
            <dt class="text-xs text-slate-600 sm:text-sm">Referencias</dt>
            <dd class="text-xl font-semibold text-slate-900 tabular">{{ $summary['referencias'] }}</dd>
        </div>
        <div class="panel px-4 py-3">
            <dt class="text-xs text-slate-600 sm:text-sm">Bultos en bodega</dt>
            <dd class="text-xl font-semibold text-slate-900 tabular">{{ number_format($summary['bultos'], 0, ',', '.') }}</dd>
        </div>
        <div class="panel px-4 py-3">
            <dt class="text-xs text-slate-600 sm:text-sm">Con stock bajo</dt>
            <dd class="text-xl font-semibold tabular {{ $summary['bajos'] > 0 ? 'text-danger-700' : 'text-slate-900' }}">{{ $summary['bajos'] }}</dd>
        </div>
    </dl>

    <div class="mb-5 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <x-filter-tabs param="estado" label="Stock" :current="$filters['estado'] ?? null" :tabs="[
            '' => ['Todas', $summary['referencias']],
            'bajo' => ['Stock bajo', $summary['bajos']],
        ]" />
        <x-search-box placeholder="Buscar referencia o medida…" :keep="['estado']" />
    </div>

    <div class="stagger grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
        @forelse($products as $product)
            @php $low = $product->stock_bultos <= \App\Models\Product::LOW_STOCK_BULTOS; @endphp
            <article class="panel flex flex-col p-5">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h3 class="truncate text-base font-semibold text-slate-900">{{ $product->name }}</h3>
                        <p class="truncate font-data text-sm text-slate-600">{{ $product->specification }}</p>
                    </div>
                    @if($low)
                        <span class="badge badge-danger"><span class="dot bg-danger-500"></span>Bajo</span>
                    @endif
                </div>

                <p class="mt-4">
                    <span class="text-2xl font-semibold tracking-tight tabular {{ $low ? 'text-danger-700' : 'text-slate-900' }}">{{ number_format($product->stock_bultos, 0, ',', '.') }}</span>
                    <span class="text-sm text-slate-600">bultos</span>
                </p>

                @if($product->notes)
                    <p class="mt-2 line-clamp-2 text-sm text-slate-600" title="{{ $product->notes }}">{{ $product->notes }}</p>
                @endif

                <div class="mt-auto flex items-center gap-1 border-t border-slate-100 pt-3 {{ $product->notes ? '' : 'mt-4' }}">
                    <a href="{{ route('inventory.movements.create', ['tipo' => 'entrada_pt', 'producto' => $product->id]) }}"
                        class="btn btn-ghost btn-sm text-ok-800 hover:bg-ok-50" aria-label="Registrar producción de {{ $product->name }}">
                        <x-icon name="factory" /> Producción</a>
                    @if($product->stock_bultos > 0)
                        <a href="{{ route('inventory.movements.create', ['tipo' => 'salida_pt', 'producto' => $product->id]) }}"
                            class="btn btn-ghost btn-sm text-warn-800 hover:bg-warn-50" aria-label="Registrar despacho de {{ $product->name }}">
                            <x-icon name="truck" /> Despacho</a>
                    @endif
                    <a href="{{ route('inventory.movements.index', ['producto' => $product->id]) }}" class="btn-icon ml-auto"
                        aria-label="Kardex de {{ $product->name }}" title="Ver movimientos"><x-icon name="list" /></a>
                </div>
            </article>
        @empty
            <div class="empty-state">
                @if(collect($filters)->filter()->isNotEmpty())
                    <p class="text-base font-semibold text-slate-900">Ninguna referencia coincide</p>
                    <a href="{{ route('products.index') }}" class="btn btn-secondary mt-2">Quitar filtros</a>
                @else
                    <p class="text-base font-semibold text-slate-900">Catálogo vacío</p>
                    <p class="max-w-md text-sm text-slate-600">Registra las referencias que produce la planta para poder cargar producción y despachos.</p>
                    @can('manage-catalog')
                        <a href="{{ route('products.create') }}" class="btn btn-primary mt-2">Crear primera referencia</a>
                    @endcan
                @endif
            </div>
        @endforelse
    </div>

    <div class="mt-6">{{ $products->links() }}</div>

@endsection
