@props(['target', 'label' => 'Dengarkan'])
{{-- Text-to-speech (Web Speech API). Kecepatan mengikuti pengaturan aksesibilitas. --}}
<button type="button" {{ $attributes->merge(['class' => 'btn btn-sm btn-outline-primary']) }} data-speak-target="{{ $target }}" aria-pressed="false">
    <i class="bi bi-volume-up me-1" aria-hidden="true"></i><span data-speak-label data-default="{{ $label }}">{{ $label }}</span>
</button>
