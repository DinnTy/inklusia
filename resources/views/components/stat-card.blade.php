@props(['icon', 'label', 'value', 'href' => null, 'hint' => null, 'tone' => null])

@php
    // Warna pastel bergiliran otomatis bila tone tidak ditentukan.
    $tone = $tone ?? \App\Support\Illustration::nextTone();
@endphp
<div class="card stat-card tone-{{ $tone }} h-100 {{ $href ? 'card-hover' : '' }}">
    <div class="card-body d-flex align-items-center gap-3">
        <span class="stat-icon" aria-hidden="true"><i class="bi {{ $icon }}"></i></span>
        <div class="min-w-0">
            <div class="stat-value" @if(is_numeric($value)) data-count="{{ (int) $value }}" @endif>{{ is_numeric($value) ? number_format($value, 0, ',', '.') : $value }}</div>
            <div class="stat-label">
                @if ($href)
                    <a href="{{ $href }}" class="stretched-link text-reset text-decoration-none">{{ $label }}</a>
                @else
                    {{ $label }}
                @endif
            </div>
            @if ($hint)
                <div class="small text-muted">{{ $hint }}</div>
            @endif
        </div>
    </div>
</div>
