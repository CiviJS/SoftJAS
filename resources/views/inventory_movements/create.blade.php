@extends('layouts.app')

@section('title', 'Registrar Movimiento')
@section('header', 'Operaciones de Inventario')

@section('content')

    <div class="flex items-center justify-between mb-8">
        <div>
            <h2 class="text-xl font-semibold text-slate-800">Registrar Movimiento</h2>
            <p class="text-sm text-slate-500 mt-0.5">Afecta los niveles de stock de forma automática.</p>
        </div>
        <a href="{{ route('inventory.movements.index') }}"
            class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium text-slate-600 bg-white border border-slate-200 rounded-lg hover:bg-slate-50 transition-all">
            Volver
        </a>
    </div>

    <form action="{{ route('inventory.movements.store') }}" method="POST" class="space-y-5" id="movementForm">
        @csrf
        {{-- Campo oculto que recibirá el ID final --}}
        <input type="hidden" name="id" id="final_id">

        {{-- PASO 1: Tipo de operación --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden p-6">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                @foreach(['salida_mp' => 'Consumo MP', 'entrada_pt' => 'Producción PT', 'salida_pt' => 'Despacho PT'] as $val => $label)
                    <label class="relative cursor-pointer">
                        <input type="radio" name="type" value="{{ $val }}" class="peer sr-only" onchange="toggleFormFields()" {{ old('type') === $val ? 'checked' : '' }} required>
                        <div class="flex flex-col gap-2 p-4 rounded-xl border-2 border-slate-200 bg-white peer-checked:border-indigo-500 peer-checked:bg-indigo-50 hover:border-slate-300 transition-all text-center">
                            <p class="text-sm font-semibold text-slate-700">{{ $label }}</p>
                        </div>
                    </label>
                @endforeach
            </div>
        </div>

        {{-- PASO 2: Recursos (Condicionales) --}}
        <div id="section_raw_material_card" style="display:none">
            <label class="block text-xs font-semibold text-slate-600 uppercase mb-1.5">Materia Prima <span class="text-red-400">*</span></label>
            <select id="raw_material_id" class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-lg">
                <option value="">— Seleccione —</option>
                @foreach($materials as $m)<option value="{{ $m->id }}">{{ $m->name }}</option>@endforeach
            </select>
        </div>

        <div id="section_product_card" style="display:none">
            <label class="block text-xs font-semibold text-slate-600 uppercase mb-1.5">Producto Terminado <span class="text-red-400">*</span></label>
            <select id="product_id" class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-lg">
                <option value="">— Seleccione —</option>
                @foreach($products as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach
            </select>
        </div>

        {{-- PASO 3: Cantidades y Detalles --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden p-6 space-y-5">
            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1.5">Cantidad (Bultos) <span class="text-red-400">*</span></label>
                <input type="number" name="quantity" required class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-lg" placeholder="0">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <label id="label_dest" class="block text-xs font-semibold text-slate-600 uppercase mb-1.5">Origen / Destino <span class="text-red-400">*</span></label>
                    <input type="text" name="destination_or_source" required class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-lg" placeholder="Ej: Turno Noche / Cliente X">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 uppercase mb-1.5">Fecha <span class="text-red-400">*</span></label>
                    <input type="date" name="movement_date" required value="{{ date('Y-m-d') }}" class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-lg">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1.5">Notas (Opcional)</label>
                <input type="text" name="notes" class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-lg" placeholder="Ej: Lote #12345">
            </div>
        </div>

        <button type="submit" class="w-full py-3 bg-indigo-600 text-white font-semibold rounded-xl hover:bg-indigo-700 transition-all">Guardar Movimiento</button>
    </form>

    <script>
        function toggleFormFields() {
            const type = document.querySelector('input[name="type"]:checked')?.value;
            const rawCard = document.getElementById('section_raw_material_card');
            const prodCard = document.getElementById('section_product_card');
            const labelDest = document.getElementById('label_dest');

            // Reset
            [rawCard, prodCard].forEach(el => el.style.display = 'none');
            document.getElementById('raw_material_id').required = false;
            document.getElementById('product_id').required = false;

            if (type === 'salida_mp') {
                rawCard.style.display = 'block';
                document.getElementById('raw_material_id').required = true;
                labelDest.textContent = 'Destino (Turno / Máquina)';
            } else if (type === 'entrada_pt' || type === 'salida_pt') {
                prodCard.style.display = 'block';
                document.getElementById('product_id').required = true;
                labelDest.textContent = type === 'entrada_pt' ? 'Origen (Planta)' : 'Destino (Cliente)';
            }
        }

        document.getElementById('movementForm').addEventListener('submit', function(e) {
            const type = document.querySelector('input[name="type"]:checked')?.value;
            const finalIdInput = document.getElementById('final_id');
            
            if (type === 'salida_mp') {
                finalIdInput.value = document.getElementById('raw_material_id').value;
            } else {
                finalIdInput.value = document.getElementById('product_id').value;
            }
        });

        document.addEventListener('DOMContentLoaded', toggleFormFields);
    </script>
@endsection