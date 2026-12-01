@props(['title', 'subtitle' => null, 'breadcrumbs' => []])

<div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-4">
    <div class="min-w-0">
        @if (count($breadcrumbs))
            <nav aria-label="Breadcrumb">
                <ol class="breadcrumb small mb-1">
                    @foreach ($breadcrumbs as $label => $url)
                        @if ($loop->last || ! $url)
                            <li class="breadcrumb-item active" aria-current="page">{{ $label }}</li>
                        @else
                            <li class="breadcrumb-item"><a href="{{ $url }}">{{ $label }}</a></li>
                        @endif
                    @endforeach
                </ol>
            </nav>
        @endif
        <h1 class="h2 ik-page-title mb-1">{{ $title }}</h1>
        @if ($subtitle)
            <p class="text-muted mb-0">{{ $subtitle }}</p>
        @endif
    </div>
    @if ($slot->isNotEmpty())
        <div class="d-flex flex-wrap gap-2">{{ $slot }}</div>
    @endif
</div>
