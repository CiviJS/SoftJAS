{{-- Mensaje de error de un campo. El id permite enlazarlo con aria-describedby="{name}-error". --}}
@props(['name'])

@error($name)
    <p id="{{ $name }}-error" class="field-error">{{ $message }}</p>
@enderror
