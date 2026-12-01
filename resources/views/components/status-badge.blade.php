@props(['status', 'label' => null])

@php
    $class = match ($status) {
        'verified', 'active', 'completed', true => 'badge-verified',
        'pending', 'submitted' => 'badge-pending',
        'rejected', 'suspended', 'needs_revision', false => 'badge-rejected',
        default => 'badge-soft',
    };
    $icon = match ($status) {
        'verified', 'completed' => 'bi-patch-check-fill',
        'pending', 'submitted' => 'bi-hourglass-split',
        'rejected', 'suspended' => 'bi-x-octagon',
        'needs_revision' => 'bi-arrow-repeat',
        'active' => 'bi-check-circle',
        'closed' => 'bi-archive',
        default => 'bi-dot',
    };
@endphp
<span {{ $attributes->merge(['class' => "badge {$class}"]) }}><i class="bi {{ $icon }} me-1" aria-hidden="true"></i>{{ $label ?? $status }}</span>
