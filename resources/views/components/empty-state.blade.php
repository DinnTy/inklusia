@props(['icon' => 'bi-inbox', 'title' => 'Belum ada data', 'message' => null, 'illus' => null])

<div {{ $attributes->merge(['class' => 'empty-state']) }}>
    @if ($illus)
        <x-illus :name="$illus" class="empty-illus" />
    @else
        <span class="empty-icon mb-3" aria-hidden="true"><i class="bi {{ $icon }}"></i></span>
    @endif
    <h2 class="h5">{{ $title }}</h2>
    @if ($message)
        <p class="text-muted mx-auto" style="max-width: 46ch">{{ $message }}</p>
    @endif
    {{ $slot }}
</div>
