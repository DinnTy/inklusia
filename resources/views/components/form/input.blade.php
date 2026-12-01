@props(['name', 'label', 'type' => 'text', 'value' => null, 'required' => false, 'help' => null, 'id' => null])

@php
    $id = $id ?? 'f-'.str_replace(['[', ']', '.'], '-', $name);
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $hasError = $errors->has($key);
@endphp
<div class="mb-3">
    <label for="{{ $id }}" class="form-label fw-semibold">
        {{ $label }} @if ($required)<span class="text-danger" aria-hidden="true">*</span><span class="visually-hidden">(wajib)</span>@endif
    </label>
    <input type="{{ $type }}" name="{{ $name }}" id="{{ $id }}"
           @if ($type !== 'password' && $type !== 'file') value="{{ old($key, $value) }}" @endif
           {{ $attributes->merge(['class' => ($type === 'file' ? 'form-control' : 'form-control').($hasError ? ' is-invalid' : '')]) }}
           @if ($required) required aria-required="true" @endif
           @if ($hasError) aria-invalid="true" @endif
           @if ($help || $hasError) aria-describedby="{{ $help ? $id.'-help ' : '' }}{{ $hasError ? $id.'-error' : '' }}" @endif>
    @if ($help)
        <div id="{{ $id }}-help" class="form-text">{{ $help }}</div>
    @endif
    @error($key)
        <div id="{{ $id }}-error" class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>
