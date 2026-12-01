@extends('layouts.app')

@section('title', $quiz->title)

@section('content')
<div class="mx-auto" style="max-width: 720px" data-flashcards
     data-answer-url="{{ route('student.attempts.answer', $attempt) }}"
     data-cards="{{ json_encode($cards) }}">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <a href="{{ route('student.practice.show', $quiz) }}" class="small"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i>{{ $quiz->title }}</a>
        <span class="small fw-bold" data-fc-counter aria-live="polite"></span>
    </div>

    <div class="flashcard" data-fc-card tabindex="0" role="button" aria-pressed="false" aria-describedby="fc-help">
        <div class="flashcard-inner">
            <div class="flashcard-face front"><span class="small text-muted">Depan</span><p class="h4 mb-0" data-fc-front id="fc-front"></p></div>
            <div class="flashcard-face back"><span class="small text-muted">Belakang</span><p class="h5 mb-0" data-fc-back id="fc-back"></p></div>
        </div>
    </div>
    <p id="fc-help" class="small text-muted mt-2">Tekan kartu, <kbd>Spasi</kbd>, atau <kbd>Enter</kbd> untuk membalik. Setelah dibalik, pilih tombol di bawah.</p>

    <div class="d-flex flex-wrap gap-2 justify-content-center mt-3">
        <x-speak-button target="[data-fc-active-text]" label="Dengarkan kartu" />
        <button type="button" class="btn btn-outline-primary" data-fc-flip><i class="bi bi-arrow-repeat me-1" aria-hidden="true"></i>Balik kartu</button>
    </div>
    <div class="d-flex flex-wrap gap-2 justify-content-center mt-3" data-fc-actions hidden>
        <button type="button" class="btn btn-outline-secondary btn-lg" data-fc-mark="0"><i class="bi bi-arrow-counterclockwise me-1" aria-hidden="true"></i>Ulang lagi</button>
        <button type="button" class="btn btn-success btn-lg" data-fc-mark="1"><i class="bi bi-check2 me-1" aria-hidden="true"></i>Sudah ingat</button>
    </div>
    <p class="text-center small mt-3" role="status" aria-live="polite" data-fc-status></p>

    <form method="POST" action="{{ route('student.attempts.finish', $attempt) }}" class="text-center mt-4" data-fc-finish hidden>
        @csrf
        <p class="fw-bold">Semua kartu sudah kamu latih!</p>
        <button class="btn btn-sun btn-lg">Selesai</button>
    </form>
    <noscript><p class="alert alert-warning mt-3">Flashcard membutuhkan JavaScript. Gunakan latihan kuis bila JavaScript tidak tersedia.</p></noscript>
</div>
@endsection
