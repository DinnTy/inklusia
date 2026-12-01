@extends('layouts.app')

@section('title', 'Latihan')

@section('content')
<x-page-header title="Latihan interaktif" subtitle="Kuis, latihan bertahap, dan flashcard. Salah itu bagian dari belajar — kamu boleh mencoba lagi."
    :breadcrumbs="['Beranda' => route('student.dashboard'), 'Latihan' => null]" />

<nav class="mb-3" aria-label="Filter jenis latihan">
    <div class="btn-group" role="group">
        @foreach (['' => 'Semua', 'quiz' => 'Kuis & latihan', 'flashcard' => 'Flashcard'] as $k => $v)
            <a href="{{ route('student.practice.index', array_filter(['type' => $k])) }}" class="btn btn-outline-primary @if(request('type', '') === $k) active @endif" @if(request('type', '') === $k) aria-current="page" @endif>{{ $v }}</a>
        @endforeach
    </div>
</nav>

@if ($quizzes->isEmpty())
    <div class="card"><x-empty-state illus="topic-book" title="Belum ada latihan" message="Latihan dari gurumu akan muncul di sini." /></div>
@else
    <div class="row g-3">
        @foreach ($quizzes as $quiz)
            @php $b = $best->get($quiz->id); @endphp
            <div class="col-md-6 col-xl-4">
                <article class="card h-100 card-hover tone-{{ \App\Support\Illustration::toneFor('q'.$quiz->id) }}">
                    <div class="card-body">
                        <span class="small text-uppercase fw-bold text-muted"><i class="bi {{ $quiz->isFlashcard() ? 'bi-card-heading' : 'bi-patch-question' }} me-1" aria-hidden="true"></i>{{ $quiz->typeLabel() }} · {{ $quiz->difficultyLabel() }}</span>
                        <h2 class="h6 mt-1"><a href="{{ route('student.practice.show', $quiz) }}" class="stretched-link text-reset text-decoration-none">{{ $quiz->title }}</a></h2>
                        <p class="small text-muted mb-2">{{ $quiz->questions_count }} {{ $quiz->isFlashcard() ? 'kartu' : 'soal' }}@if($quiz->competency) · {{ $quiz->competency->name }}@endif</p>
                        @if ($b)
                            <span class="badge bg-light text-dark border">{{ $quiz->isFlashcard() ? 'Sudah dilatih '.$b->tries.'×' : 'Hasil terbaik '.$b->best.'%' }}</span>
                        @else
                            <span class="badge badge-soft">Belum dicoba</span>
                        @endif
                    </div>
                </article>
            </div>
        @endforeach
    </div>
    <div class="mt-3">{{ $quizzes->links() }}</div>
@endif
@endsection
