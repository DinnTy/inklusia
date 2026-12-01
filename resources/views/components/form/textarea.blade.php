@props(['name', 'label', 'value' => null, 'required' => false, 'help' => null, 'rows' => 4, 'id' => null])

@php
    $id = $id ?? 'f-'.$name;
    $hasError = $errors->has($name);
@endphp
<div class="mb-3">
    <label for="{{ $id }}" class="form-label fw-semibold">
        {{ $label }} @if ($required)<span class="text-danger" aria-hidden="true">*</span><span class="visually-hidden">(wajib)</span>@endif
    </label>
    <textarea name="{{ $name }}" id="{{ $id }}" rows="{{ $rows }}"
              {{ $attributes->merge(['class' => 'form-control'.($hasError ? ' is-invalid' : '')]) }}
              @if ($required) required aria-required="true" @endif
              @if ($hasError) aria-invalid="true" @endif
              @if ($help || $hasError) aria-describedby="{{ $help ? $id.'-help ' : '' }}{{ $hasError ? $id.'-error' : '' }}" @endif>{{ old($name, $value) }}</textarea>
    @if ($help)
        <div id="{{ $id }}-help" class="form-text">{{ $help }}</div>
    @endif
    @error($name)
        <div id="{{ $id }}-error" class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>
