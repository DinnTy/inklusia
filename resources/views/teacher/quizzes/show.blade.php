@extends('layouts.app')

@section('title', $quiz->title)

@section('content')
<x-page-header :title="$quiz->title" :subtitle="$quiz->typeLabel().' · '.$quiz->difficultyLabel().' · '.($quiz->is_published ? 'Terbit' : 'Draf')"
    :breadcrumbs="['Dashboard' => route('dashboard'), 'Latihan' => route('quizzes.index'), $quiz->title => null]">
    <a href="{{ route('quizzes.questions.create', $quiz) }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>{{ $quiz->isFlashcard() ? 'Tambah kartu' : 'Tambah soal' }}</a>
    <a href="{{ route('quizzes.edit', $quiz) }}" class="btn btn-outline-primary"><i class="bi bi-gear me-1" aria-hidden="true"></i>Pengaturan</a>
    <a href="{{ route('quizzes.results', $quiz) }}" class="btn btn-light"><i class="bi bi-bar-chart me-1" aria-hidden="true"></i>Hasil siswa</a>
</x-page-header>

<div class="row g-4">
    <div class="col-lg-8">
        @if ($quiz->questions->isEmpty())
            <div class="card"><x-empty-state icon="bi-patch-question" title="Belum ada soal" message="Tambahkan soal: pilihan ganda, benar/salah, mencocokkan, mengurutkan, atau kartu flashcard.">
                <a href="{{ route('quizzes.questions.create', $quiz) }}" class="btn btn-primary">Tambah soal pertama</a>
            </x-empty-state></div>
        @else
            <ol class="list-unstyled vstack gap-3">
                @foreach ($quiz->questions as $i => $q)
                    <li class="card" id="q-{{ $q->id }}">
                        <div class="card-body">
                            <div class="d-flex justify-content-between gap-2 flex-wrap">
                                <span class="badge badge-soft">{{ $i + 1 }}. {{ $q->typeLabel() }}</span>
                                <div class="d-flex gap-1">
                                    <form method="POST" action="{{ route('quizzes.questions.move', [$quiz, $q, 'up']) }}">@csrf @method('PATCH')<button class="btn btn-sm btn-light" @disabled($loop->first) data-no-spinner="1" aria-label="Naikkan soal {{ $i + 1 }}"><i class="bi bi-arrow-up" aria-hidden="true"></i></button></form>
                                    <form method="POST" action="{{ route('quizzes.questions.move', [$quiz, $q, 'down']) }}">@csrf @method('PATCH')<button class="btn btn-sm btn-light" @disabled($loop->last) data-no-spinner="1" aria-label="Turunkan soal {{ $i + 1 }}"><i class="bi bi-arrow-down" aria-hidden="true"></i></button></form>
                                    <a href="{{ route('quizzes.questions.edit', [$quiz, $q]) }}" class="btn btn-sm btn-outline-primary" aria-label="Edit soal {{ $i + 1 }}"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                                    <x-delete-button :action="route('quizzes.questions.destroy', [$quiz, $q])" confirm="Hapus soal ini?" />
                                </div>
                            </div>
                            <p class="fw-semibold mt-2 mb-2">{{ $q->prompt }}</p>
                            @switch($q->type)
                                @case('matching')
                                    <ul class="small mb-2">@foreach ($q->options as $o)<li>{{ $o->label }} ↔ {{ $o->match_text }}</li>@endforeach</ul>
                                    @break
                                @case('ordering')
                                    <ol class="small mb-2">@foreach ($q->options->sortBy('position') as $o)<li>{{ $o->label }}</li>@endforeach</ol>
                                    @break
                                @case('flashcard')
                                    <p class="small mb-2"><strong>Belakang:</strong> {{ $q->explanation }}</p>
                                    @break
                                @default
                                    <ul class="small mb-2 list-unstyled">@foreach ($q->options as $o)<li>@if($o->is_correct)<i class="bi bi-check-circle-fill text-success me-1" aria-hidden="true"></i><span class="visually-hidden">Jawaban benar: </span>@else<i class="bi bi-circle me-1 text-muted" aria-hidden="true"></i>@endif{{ $o->label }}</li>@endforeach</ul>
                            @endswitch
                            @if ($q->hint)<p class="small text-muted mb-0"><i class="bi bi-lightbulb me-1" aria-hidden="true"></i>{{ $q->hint }}</p>@endif
                        </div>
                    </li>
                @endforeach
            </ol>
        @endif
    </div>
    <div class="col-lg-4">
        <div class="card">
            <div class="card-body small">
                <dl class="mb-0">
                    <dt>Kompetensi</dt><dd>{{ $quiz->competency?->name ?? '—' }}</dd>
                    <dt>Materi terkait</dt><dd>@if($quiz->material)<a href="{{ route('learning.show', $quiz->material) }}">{{ $quiz->material->title }}</a>@else — @endif</dd>
                    <dt>Batas tuntas</dt><dd>{{ $quiz->passing_score }}%</dd>
                    <dt>Petunjuk</dt><dd>{{ $quiz->show_hints ? 'Diizinkan' : 'Tidak' }}</dd>
                    <dt>Akses</dt><dd>{{ $quiz->visibility === 'public' ? 'Semua siswa' : $quiz->students->pluck('full_name')->implode(', ') }}</dd>
                </dl>
            </div>
        </div>
        <div class="alert alert-info small mt-3 mb-0">Tips: tulis <strong>petunjuk</strong> yang menuntun tanpa membocorkan jawaban, dan <strong>penjelasan</strong> yang membantu siswa memahami alasannya.</div>
    </div>
</div>
@endsection
