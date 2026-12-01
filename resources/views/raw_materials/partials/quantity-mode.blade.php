{{--
    Cantidad de materia prima por bultos o por peso total. Lo usan el ingreso, el consumo y el desecho.
    Envía: mode (bultos|peso), quantity, net_quantity, net_unit (base|t). Validación: HandlesWeightQuantity.

    Requiere en el x-data padre un getter `material` = { unit: 'kg'|'l'|'ml', volumen, unidades, stock } o null.

    Parámetros:
      $direction   'in' | 'out'   (en salidas se avisa si no alcanza el stock)
      $question    Pregunta del selector, ej. "¿Cómo viene la carga?"
      $bagsLabel   Etiqueta del campo de bultos, ej. "Cantidad recibida"
      $netLabel    Etiqueta del campo de peso, ej. "Cantidad total recibida"
      $netHint     Ayuda bajo el campo de peso
      $byWeightHelp Ayuda de la opción "por peso"
      $totalLabel  Texto de la vista previa, ej. "Total neto que ingresa"
      $active      (opcional) expresión JS del padre; si es falsa, todos los campos van deshabilitados
--}}
@php
    $active = $active ?? 'true';
    $out = ($direction ?? 'in') === 'out';
    $byBagsHelp = $byBagsHelp ?? ($out ? 'Cuentas bultos completos. El total se calcula solo.' : 'Sabes cuántos llegaron. El total se calcula solo.');
@endphp

<div class="space-y-5" x-data="{
        mode: @js(old('mode', 'bultos')),
        quantity: @js(old('quantity', '')),
        net: @js(old('net_quantity', '')),
        netUnit: @js(old('net_unit', 'base')),
        get on() { return {{ $active }} },
        get unitLabel() { return this.material ? ({ kg: 'kg', l: 'L', ml: 'ml' })[this.material.unit] : '' },
        get physical() { return this.material ? ({ kg: 'bultos', l: 'canecas', ml: 'envases' })[this.material.unit] : 'unidades' },
        fmt(n) { return Number(n).toLocaleString('es-CO', { maximumFractionDigits: 2 }) },
        {{-- Mismo cálculo que InventoryMovementService: bultos × contenido, o el peso exacto (t × 1000) --}}
        get netBase() {
            if (!this.material) return 0;
            if (this.mode === 'peso') {
                const n = parseFloat(this.net);
                return n > 0 ? (this.netUnit === 't' && this.material.unit === 'kg' ? n * 1000 : n) : 0;
            }
            const q = parseInt(this.quantity, 10);
            return q > 0 ? q * this.material.volumen : 0;
        },
        get bagsEstimated() { return this.mode === 'peso' && !(parseInt(this.quantity, 10) > 0) },
        get bags() {
            const q = parseInt(this.quantity, 10);
            if (!this.bagsEstimated) return q > 0 ? q : 0;
            const est = this.material?.volumen ? Math.round(this.netBase / this.material.volumen) : 0;
            return @js($out) ? Math.min(est, this.material?.unidades ?? 0) : est;
        },
        get total() { return this.netBase > 0 ? this.fmt(this.netBase) : null },
        get shortage() {
            if (!@js($out) || !this.material) return null;
            if (this.mode === 'peso' && this.netBase > this.material.stock + 0.005) return 'Solo hay ' + this.fmt(this.material.stock) + ' ' + this.unitLabel + ' en bodega.';
            if (!this.bagsEstimated && this.bags > this.material.unidades) return 'Solo hay ' + this.fmt(this.material.unidades) + ' ' + this.physical + ' en bodega.';
            return null;
        },
    }"
    x-effect="if (material && material.unit !== 'kg' && netUnit === 't') netUnit = 'base'">

    <fieldset>
        <legend class="field-label">{{ $question }} <span class="field-required" aria-hidden="true">*</span></legend>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <label class="relative">
                <input type="radio" name="mode" value="bultos" x-model="mode" :disabled="!on" class="peer sr-only" @checked(old('mode', 'bultos') === 'bultos')>
                <span class="choice items-start text-left peer-checked:border-brand-500 peer-checked:bg-brand-50 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-brand-500">
                    <span>Por <span x-text="physical">bultos</span></span>
                    <span class="text-xs font-normal text-slate-600">{{ $byBagsHelp }}</span>
                </span>
            </label>
            <label class="relative">
                <input type="radio" name="mode" value="peso" x-model="mode" :disabled="!on" class="peer sr-only" @checked(old('mode') === 'peso')>
                <span class="choice items-start text-left peer-checked:border-brand-500 peer-checked:bg-brand-50 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-brand-500">
                    <span>Por peso o volumen total</span>
                    <span class="text-xs font-normal text-slate-600">{{ $byWeightHelp }}</span>
                </span>
            </label>
        </div>
        <x-field-error name="mode" />
    </fieldset>

    {{-- Por peso. Los campos ocultos van deshabilitados y no se envían. --}}
    <div x-cloak x-show="mode === 'peso'" class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <div>
            <label for="net_quantity" class="field-label">{{ $netLabel }} <span class="field-required" aria-hidden="true">*</span></label>
            <div class="flex gap-2">
                <input type="number" name="net_quantity" id="net_quantity" min="0.01" step="0.01" inputmode="decimal"
                    x-model="net" :required="on && mode === 'peso'" :disabled="!on || mode !== 'peso'"
                    value="{{ old('net_quantity') }}" placeholder="{{ $out ? '50' : '5000' }}" class="field-input font-data"
                    aria-describedby="net_quantity-hint @error('net_quantity') net_quantity-error @enderror"
                    @error('net_quantity') aria-invalid="true" @enderror>
                <select name="net_unit" x-model="netUnit" :disabled="!on || mode !== 'peso'" aria-label="Unidad de la cantidad total"
                    class="field-input w-auto shrink-0">
                    <option value="base" x-text="unitLabel || 'kg'">kg</option>
                    <option value="t" :disabled="material && material.unit !== 'kg'">t (toneladas)</option>
                </select>
            </div>
            <p id="net_quantity-hint" class="field-hint">{{ $netHint }}</p>
            <x-field-error name="net_quantity" />
            <x-field-error name="net_unit" />
        </div>

        <div>
            <label for="quantity_peso" class="field-label">Número de <span x-text="physical">bultos</span> <span class="field-optional">Opcional</span></label>
            <input type="number" name="quantity" id="quantity_peso" min="1" step="1" inputmode="numeric"
                x-model="quantity" :disabled="!on || mode !== 'peso'" class="field-input font-data"
                aria-describedby="quantity_peso-hint">
            <p id="quantity_peso-hint" class="field-hint">Si no lo sabes, se estima con el contenido por envase.</p>
        </div>
    </div>

    {{-- Por bultos --}}
    <div x-show="mode !== 'peso'">
        <label for="quantity" class="field-label">
            {{ $bagsLabel }} (<span x-text="physical">unidades</span>) <span class="field-required" aria-hidden="true">*</span>
        </label>
        <div class="relative sm:max-w-60">
            <input type="number" name="quantity" id="quantity" min="1" step="1" inputmode="numeric"
                x-model="quantity" :required="on && mode !== 'peso'" :disabled="!on || mode === 'peso'"
                value="{{ old('quantity') }}" placeholder="10" class="field-input pr-20 font-data"
                @error('quantity') aria-invalid="true" aria-describedby="quantity-error" @enderror>
            <span class="field-suffix" x-text="physical">uds</span>
        </div>
        <x-field-error name="quantity" />
    </div>

    <p x-cloak x-show="shortage" x-text="shortage" class="field-error" role="status"></p>

    {{-- Vista previa del total neto --}}
    <div x-cloak x-show="total" aria-live="polite"
        class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1 rounded-lg border px-4 py-3 text-sm {{ $out ? 'border-slate-200 bg-slate-50' : 'border-brand-200 bg-brand-50' }}">
        <span class="{{ $out ? 'text-slate-700' : 'text-brand-800' }}">{{ $totalLabel }}</span>
        <span class="text-right">
            <span class="font-semibold tabular {{ $out ? 'text-slate-900' : 'text-brand-800' }}" x-text="total + ' ' + unitLabel"></span>
            <span class="block text-xs tabular {{ $out ? 'text-slate-600' : 'text-brand-700' }}" x-show="mode === 'peso'"
                x-text="bags > 0 ? (bagsEstimated ? '≈ ' : '') + fmt(bags) + ' ' + physical + (bagsEstimated ? ' de ' + fmt(material?.volumen ?? 0) + ' ' + unitLabel : '') : 'bulto abierto: no cambia el conteo de ' + physical"></span>
        </span>
    </div>
</div>
