{{--
    Campos compartidos de máquina (crear / editar). Variable opcional: $machine
--}}
@php
    $machine = $machine ?? null;
    $dateValue = fn ($field) => old($field, $machine?->{$field}?->format('Y-m-d'));
    $statusOptions = [
        'activa' => ['Activa', 'bg-ok-500', 'peer-checked:border-ok-500 peer-checked:bg-ok-50'],
        'mantenimiento' => ['Mantenimiento', 'bg-warn-400', 'peer-checked:border-warn-400 peer-checked:bg-warn-50'],
        'inactiva' => ['Inactiva', 'bg-danger-500', 'peer-checked:border-danger-500 peer-checked:bg-danger-50'],
    ];
@endphp

<section class="panel" aria-labelledby="sec-photo" x-data="imageInput(@js($machine?->image_url))">
    <div class="panel-header">
        <h3 id="sec-photo" class="panel-title">Foto del equipo</h3>
        <span class="text-xs text-slate-500">Opcional</span>
    </div>
    <div class="flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:p-6">
        <div class="relative aspect-[16/9] w-full shrink-0 overflow-hidden rounded-lg bg-slate-100 ring-1 ring-slate-200 sm:w-56">
            <template x-if="preview">
                <img :src="preview" alt="Vista previa de la foto" class="absolute inset-0 size-full object-cover">
            </template>
            <span x-show="!preview" class="flex size-full flex-col items-center justify-center gap-1 text-slate-400">
                <x-icon name="photo" class="size-8" />
                <span class="text-xs">Sin foto</span>
            </span>
            <span x-cloak x-show="busy" class="absolute inset-0 flex items-center justify-center bg-white/80 text-sm font-medium text-slate-700">Optimizando…</span>
        </div>

        <div class="min-w-0 flex-1 space-y-2">
            <label for="image" class="btn btn-secondary cursor-pointer">
                <x-icon name="photo" />
                <span x-text="preview ? 'Cambiar foto' : 'Subir foto'">Subir foto</span>
            </label>
            <input type="file" name="image" id="image" x-ref="file" @change="pick" class="sr-only"
                accept="image/jpeg,image/png,image/webp"
                @error('image') aria-invalid="true" aria-describedby="image-error" @enderror>
            <button type="button" x-cloak x-show="preview" @click="clear" class="btn btn-ghost text-danger-700 hover:bg-danger-50">Quitar</button>
            <input type="hidden" name="remove_image" :value="removed ? 1 : 0">

            <p class="field-hint">JPG, PNG o WebP. Se optimiza automáticamente (máx. 960 px, formato WebP) para que la página cargue rápido.</p>
            <p x-cloak x-show="info" class="text-xs text-slate-600 tabular" x-text="'Tamaño: ' + info"></p>
            <x-field-error name="image" />
        </div>
    </div>
</section>

<section class="panel" aria-labelledby="sec-ident">
    <div class="panel-header"><h3 id="sec-ident" class="panel-title">Identificación</h3></div>
    <div class="panel-body grid grid-cols-1 gap-5 space-y-0 sm:grid-cols-2">
        <div>
            <label for="name" class="field-label">Nombre / identificador <span class="field-required" aria-hidden="true">*</span></label>
            <input type="text" name="name" id="name" required maxlength="255" value="{{ old('name', $machine?->name) }}"
                placeholder="Ej: EXTRUSORA 1" class="field-input uppercase placeholder:normal-case"
                @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
            <x-field-error name="name" />
        </div>
        <div>
            <label for="type" class="field-label">Tipo de maquinaria</label>
            <select name="type" id="type" class="field-input"
                @error('type') aria-invalid="true" aria-describedby="type-error" @enderror>
                @foreach(\App\Models\Machine::TYPES as $type)
                    <option value="{{ $type }}" @selected(old('type', $machine?->type ?? 'extrusora') === $type)>{{ ucfirst($type) }}</option>
                @endforeach
            </select>
            <x-field-error name="type" />
        </div>
        <div>
            <label for="brand" class="field-label">Marca / fabricante <span class="field-required" aria-hidden="true">*</span></label>
            <input type="text" name="brand" id="brand" required maxlength="255" value="{{ old('brand', $machine?->brand) }}"
                placeholder="Ej: Schneider" class="field-input"
                @error('brand') aria-invalid="true" aria-describedby="brand-error" @enderror>
            <x-field-error name="brand" />
        </div>
        <div>
            <label for="model" class="field-label">Modelo <span class="field-optional">Opcional</span></label>
            <input type="text" name="model" id="model" maxlength="255" value="{{ old('model', $machine?->model) }}"
                placeholder="Ej: TSJ-60" class="field-input"
                @error('model') aria-invalid="true" aria-describedby="model-error" @enderror>
            <x-field-error name="model" />
        </div>
    </div>
</section>

<section class="panel" aria-labelledby="sec-screw">
    <div class="panel-header">
        <h3 id="sec-screw" class="panel-title">Husillo</h3>
        <span class="text-xs text-slate-500">Opcional</span>
    </div>
    <div class="panel-body grid grid-cols-1 gap-5 space-y-0 sm:grid-cols-2">
        <div>
            <label for="screw_diameter_mm" class="field-label">Diámetro</label>
            <div class="relative">
                <input type="number" name="screw_diameter_mm" id="screw_diameter_mm" step="0.01" min="0.01" inputmode="decimal"
                    value="{{ old('screw_diameter_mm', $machine?->screw_diameter_mm) }}" placeholder="60" class="field-input pr-12 font-data"
                    @error('screw_diameter_mm') aria-invalid="true" aria-describedby="screw_diameter_mm-error" @enderror>
                <span class="field-suffix">mm</span>
            </div>
            <x-field-error name="screw_diameter_mm" />
        </div>
        <div>
            <label for="screw_ratio" class="field-label">Relación L/D</label>
            <input type="text" name="screw_ratio" id="screw_ratio" maxlength="255" value="{{ old('screw_ratio', $machine?->screw_ratio) }}"
                placeholder="Ej: 28:1" class="field-input font-data"
                @error('screw_ratio') aria-invalid="true" aria-describedby="screw_ratio-error" @enderror>
            <x-field-error name="screw_ratio" />
        </div>
    </div>
</section>

<section class="panel" aria-labelledby="sec-freq">
    <div class="panel-header"><h3 id="sec-freq" class="panel-title">Plan de mantenimiento</h3></div>
    <div class="panel-body grid grid-cols-1 gap-5 space-y-0 sm:grid-cols-2">
        <div>
            <label for="maintenance_frequency_days" class="field-label">Cada cuánto, mantenimiento general <span class="field-required" aria-hidden="true">*</span></label>
            <div class="relative">
                <input type="number" name="maintenance_frequency_days" id="maintenance_frequency_days" required step="1" min="1" inputmode="numeric"
                    value="{{ old('maintenance_frequency_days', $machine?->maintenance_frequency_days ?? 180) }}" class="field-input pr-14 font-data"
                    @error('maintenance_frequency_days') aria-invalid="true" aria-describedby="maintenance_frequency_days-error" @enderror>
                <span class="field-suffix">días</span>
            </div>
            <x-field-error name="maintenance_frequency_days" />
        </div>
        <div>
            <label for="Oil_Change_frecuency_days" class="field-label">Cada cuánto, cambio de aceite <span class="field-required" aria-hidden="true">*</span></label>
            <div class="relative">
                <input type="number" name="Oil_Change_frecuency_days" id="Oil_Change_frecuency_days" required step="1" min="1" inputmode="numeric"
                    value="{{ old('Oil_Change_frecuency_days', $machine?->Oil_Change_frecuency_days ?? 180) }}" class="field-input pr-14 font-data"
                    @error('Oil_Change_frecuency_days') aria-invalid="true" aria-describedby="Oil_Change_frecuency_days-error" @enderror>
                <span class="field-suffix">días</span>
            </div>
            <x-field-error name="Oil_Change_frecuency_days" />
        </div>
        <div>
            <label for="last_maintenance_at" class="field-label">Último mantenimiento general</label>
            <input type="date" name="last_maintenance_at" id="last_maintenance_at" max="{{ now()->toDateString() }}"
                value="{{ $dateValue('last_maintenance_at') }}" class="field-input font-data"
                @error('last_maintenance_at') aria-invalid="true" aria-describedby="last_maintenance_at-error" @enderror>
            <x-field-error name="last_maintenance_at" />
        </div>
        <div>
            <label for="last_OilChange_at" class="field-label">Último cambio de aceite</label>
            <input type="date" name="last_OilChange_at" id="last_OilChange_at" max="{{ now()->toDateString() }}"
                value="{{ $dateValue('last_OilChange_at') }}" class="field-input font-data"
                @error('last_OilChange_at') aria-invalid="true" aria-describedby="last_OilChange_at-error" @enderror>
            <x-field-error name="last_OilChange_at" />
        </div>
        <p class="field-hint sm:col-span-2 -mt-2">Las fechas se actualizan solas al registrar mantenimientos; aquí solo se cargan las iniciales o se corrigen.</p>
    </div>
</section>

<fieldset class="panel">
    <legend class="sr-only">Estado operativo</legend>
    <div class="panel-header"><p class="panel-title" aria-hidden="true">Estado operativo</p></div>
    <div class="p-5 sm:p-6">
        <div class="grid grid-cols-3 gap-3">
            @foreach($statusOptions as $value => [$label, $dot, $checked])
                <label class="relative">
                    <input type="radio" name="status" value="{{ $value }}" class="peer sr-only"
                        @checked(old('status', $machine?->status ?? 'activa') === $value)>
                    <span class="choice {{ $checked }} peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-brand-500">
                        <span class="dot size-2.5 {{ $dot }}"></span>
                        {{ $label }}
                    </span>
                </label>
            @endforeach
        </div>
        <x-field-error name="status" />
    </div>
</fieldset>
