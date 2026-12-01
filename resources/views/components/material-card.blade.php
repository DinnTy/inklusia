@props(['material', 'actions' => null, 'status' => null])

@php
    $tone = \App\Support\Illustration::toneFor($material->category?->slug ?? $material->subject);
    $icon = $material->category?->icon ?? 'bi-journal-richtext';
@endphp
<article class="card card-hover material-card h-100 tone-{{ $tone }}">
    <div class="ik-cover" aria-hidden="true">
        <span class="cover-tag badge text-bg-light">{{ $material->category?->name ?? $material->subject }}</span>
        <span class="cover-icon"><i class="bi {{ $icon }}"></i></span>
        <span class="cover-format">
            @foreach ($material->formats->take(4) as $f)
                <span title="{{ $f->format->name }}"><i class="bi {{ $f->format->icon }}"></i></span>
            @endforeach
        </span>
    </div>
    <div class="card-body d-flex flex-column">
        <div class="d-flex flex-wrap gap-1 mb-2">
            <span class="badge badge-soft">{{ $material->levelLabel() }}</span>
            <span class="badge text-bg-light border">{{ $material->difficultyLabel() }}</span>
            @if ($material->hasSimplified())<span class="badge text-bg-light border" title="Tersedia versi bahasa sederhana"><i class="bi bi-chat-square-text me-1" aria-hidden="true"></i>Sederhana</span>@endif
            @if (count($material->stepList()))<span class="badge text-bg-light border" title="Tersedia langkah demi langkah"><i class="bi bi-list-ol me-1" aria-hidden="true"></i>Bertahap</span>@endif
            @if ($status === 'completed')<span class="badge bg-success"><i class="bi bi-check-lg me-1" aria-hidden="true"></i>Selesai</span>@elseif ($status === 'in_progress')<span class="badge bg-primary">Sedang dipelajari</span>@endif
            @if ($material->visibility === 'assigned')
                <span class="badge text-bg-light border"><i class="bi bi-person-check me-1" aria-hidden="true"></i>Khusus</span>
            @endif
            @unless ($material->is_published)
                <span class="badge badge-pending">Draf</span>
            @endunless
        </div>
        <h3 class="material-title mb-1">
            <a href="{{ route('learning.show', $material) }}" class="text-decoration-none text-reset stretched-link">{{ $material->title }}</a>
        </h3>
        <p class="small text-muted mb-2">{{ $material->subject }}</p>
        @if ($material->relationLoaded('learningNeeds') && $material->learningNeeds->isNotEmpty())
            <p class="small mb-2"><span class="visually-hidden">Cocok untuk: </span>
                @foreach ($material->learningNeeds->take(2) as $need)
                    <span class="badge text-bg-light border fw-semibold"><i class="bi {{ $need->icon }} me-1" aria-hidden="true"></i>{{ $need->name }}</span>
                @endforeach
                @if ($material->learningNeeds->count() > 2)<span class="text-muted">+{{ $material->learningNeeds->count() - 2 }}</span>@endif
            </p>
        @endif
        @if ($material->description)
            <p class="small mb-0">{{ \Illuminate\Support\Str::limit($material->description, 100) }}</p>
        @endif
        <p class="visually-hidden">Format tersedia: {{ $material->formats->map(fn ($f) => $f->format->name)->join(', ') }}</p>
    </div>
    @if ($actions)
        <div class="card-footer d-flex gap-2 position-relative" style="z-index: 2">{{ $actions }}</div>
    @endif
</article>
