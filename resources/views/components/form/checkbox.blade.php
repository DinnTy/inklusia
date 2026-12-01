@props(['name', 'label', 'checked' => false, 'help' => null, 'value' => 1, 'id' => null, 'switch' => true])

@php
    $id = $id ?? 'f-'.$name;
    $isChecked = old($name) !== null ? (bool) old($name) : (bool) $checked;
@endphp
<div class="form-check {{ $switch ? 'form-switch' : '' }} mb-3">
    <input type="hidden" name="{{ $name }}" value="0">
    <input class="form-check-input @error($name) is-invalid @enderror" type="checkbox" @if ($switch) role="switch" @endif
           name="{{ $name }}" id="{{ $id }}" value="{{ $value }}" @checked($isChecked)
           @if ($help) aria-describedby="{{ $id }}-help" @endif {{ $attributes }}>
    <label class="form-check-label fw-semibold" for="{{ $id }}">{{ $label }}</label>
    @if ($help)
        <div id="{{ $id }}-help" class="form-text">{{ $help }}</div>
    @endif
    @error($name)
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>
