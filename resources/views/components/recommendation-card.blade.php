@props(['rec'])
@php
    $item = $rec->recommendable;
    $isQuiz = $item instanceof \App\Models\Quiz;
    $url = $isQuiz ? route('student.practice.show', $item) : route('learning.show', $item);
    $tone = \App\Support\Illustration::toneFor($isQuiz ? 'q'.$item->id : ($item->subject ?? $item->title));
    $icon = $isQuiz ? ($item->isFlashcard() ? 'bi-card-heading' : 'bi-patch-question') : 'bi-journal-richtext';
    $kind = $isQuiz ? $item->typeLabel() : 'Materi';
@endphp
<article {{ $attributes->merge(['class' => 'card rec-card h-100 tone-'.$tone]) }} aria-labelledby="rec-{{ $rec->id }}">
    <div class="card-body d-flex flex-column">
        <div class="d-flex align-items-start gap-3 mb-2">
            <span class="rec-icon" aria-hidden="true"><i class="bi {{ $icon }}"></i></span>
            <div class="min-w-0">
                <span class="small text-uppercase fw-bold text-muted">{{ $kind }} · {{ $item->difficultyLabel() }}</span>
                <h3 id="rec-{{ $rec->id }}" class="h6 mb-0"><a href="{{ $url }}" class="stretched-link text-reset text-decoration-none">{{ $item->title }}</a></h3>
            </div>
        </div>
        <div class="rec-why mt-auto">
            <span class="small fw-bold"><i class="bi bi-lightbulb me-1" aria-hidden="true"></i>Kenapa ini untukmu?</span>
            <ul class="small mb-0 ps-3">
                @foreach ($rec->reasons as $reason)
                    <li>{{ $reason }}</li>
                @endforeach
            </ul>
        </div>
    </div>
    <div class="card-footer bg-transparent border-0 pt-0 d-flex justify-content-end position-relative" style="z-index:2">
        <form method="POST" action="{{ route('student.recommendations.dismiss', $rec) }}">
            @csrf @method('PATCH')
            <button type="submit" class="btn btn-link btn-sm text-muted p-0" data-no-spinner="1">Lewati dulu<span class="visually-hidden"> {{ $item->title }}</span></button>
        </form>
    </div>
</article>
