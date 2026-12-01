@props(['name', 'label', 'options' => [], 'value' => null, 'required' => false, 'help' => null, 'placeholder' => null, 'id' => null])

@php
    $id = $id ?? 'f-'.$name;
    $hasError = $errors->has($name);
    $current = (string) old($name, $value);
@endphp
<div class="mb-3">
    <label for="{{ $id }}" class="form-label fw-semibold">
        {{ $label }} @if ($required)<span class="text-danger" aria-hidden="true">*</span><span class="visually-hidden">(wajib)</span>@endif
    </label>
    <select name="{{ $name }}" id="{{ $id }}"
            {{ $attributes->merge(['class' => 'form-select'.($hasError ? ' is-invalid' : '')]) }}
            @if ($required) required aria-required="true" @endif
            @if ($hasError) aria-invalid="true" @endif
            @if ($help || $hasError) aria-describedby="{{ $help ? $id.'-help ' : '' }}{{ $hasError ? $id.'-error' : '' }}" @endif>
        @if ($placeholder !== null)
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach ($options as $optValue => $optLabel)
            <option value="{{ $optValue }}" @selected($current === (string) $optValue)>{{ $optLabel }}</option>
        @endforeach
    </select>
    @if ($help)
        <div id="{{ $id }}-help" class="form-text">{{ $help }}</div>
    @endif
    @error($name)
        <div id="{{ $id }}-error" class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>
