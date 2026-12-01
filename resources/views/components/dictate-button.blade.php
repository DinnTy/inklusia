@props(['target'])
{{-- Speech-to-text: hanya tampil bila browser mendukung (Chrome/Edge/Safari). --}}
<button type="button" {{ $attributes->merge(['class' => 'btn btn-sm btn-outline-secondary']) }} data-dictate-target="{{ $target }}" aria-pressed="false" hidden>
    <i class="bi bi-mic me-1" aria-hidden="true"></i><span data-dictate-label>Bicara</span>
</button>
