@extends('layouts.app')

@section('title', $quiz->title.' — Soal '.$number)

@section('content')
@php
    $feedback = session('quiz_feedback');
    $feedback = $feedback && ($feedback['question_id'] ?? null) === $question->id ? $feedback : null;
    $percent = $total ? (int) round(($number - 1) / $total * 100) : 0;
@endphp
<div class="quiz-shell mx-auto" style="max-width: 820px" data-quiz
     data-answer-url="{{ route('student.attempts.answer', $attempt) }}"
     data-hint-url="{{ route('student.attempts.hint', [$attempt, $question]) }}"
     data-question="{{ $question->id }}" data-type="{{ $question->type }}">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <a href="{{ route('student.practice.show', $quiz) }}" class="small"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i>{{ $quiz->title }}</a>
        <span class="small fw-bold">Soal {{ $number }} dari {{ $total }}</span>
    </div>
    <div class="progress mb-4" style="height:12px" role="progressbar" aria-label="Kemajuan latihan" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100">
        <div class="progress-bar bg-success" style="width: {{ $percent }}%"></div>
    </div>

    <div class="card quiz-card">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between gap-2 mb-2 flex-wrap">
                <span class="badge badge-soft">{{ $question->typeLabel() }}</span>
                <x-speak-button target="#q-prompt" label="Dengarkan soal" />
            </div>
            <h1 id="q-prompt" class="h4 quiz-prompt mb-4">{{ $question->prompt }}</h1>

            <form method="POST" action="{{ route('student.attempts.answer', $attempt) }}" data-quiz-form data-ajax novalidate>
                @csrf
                <input type="hidden" name="question_id" value="{{ $question->id }}">
                <input type="hidden" name="used_hint" value="{{ $hintUsed ? 1 : 0 }}" data-used-hint>

                @switch($question->type)
                    @case('matching')
                        <p class="small text-muted" id="match-help">Pilih pasangan yang cocok untuk setiap baris dari daftar di sebelahnya.</p>
                        <div class="vstack gap-2" aria-describedby="match-help">
                            @foreach ($data['left'] as $i => $left)
                                <div class="row g-2 align-items-center match-row">
                                    <div class="col-sm-6"><label for="pair-{{ $left['id'] }}" class="fw-semibold mb-0">{{ $left['label'] }}</label></div>
                                    <div class="col-sm-6">
                                        <select id="pair-{{ $left['id'] }}" name="pairs[{{ $left['id'] }}]" class="form-select" required>
                                            <option value="">Pilih pasangan…</option>
                                            @foreach ($data['right'] as $right)<option value="{{ $right['id'] }}">{{ $right['label'] }}</option>@endforeach
                                        </select>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        @break

                    @case('ordering')
                        <p class="small text-muted" id="order-help">Susun ke urutan yang benar. Geser kartu dengan mouse/sentuh, atau pakai tombol panah naik/turun.</p>
                        <ol class="order-list list-unstyled vstack gap-2" data-order-list aria-describedby="order-help">
                            @foreach ($data['items'] as $item)
                                <li class="order-item" draggable="true" data-id="{{ $item['id'] }}">
                                    <input type="hidden" name="order[]" value="{{ $item['id'] }}">
                                    <span class="order-grip" aria-hidden="true"><i class="bi bi-grip-vertical"></i></span>
                                    <span class="flex-grow-1" data-order-label>{{ $item['label'] }}</span>
                                    <span class="btn-group btn-group-sm">
                                        <button type="button" class="btn btn-light" data-move="up" aria-label="Naikkan: {{ $item['label'] }}"><i class="bi bi-arrow-up" aria-hidden="true"></i></button>
                                        <button type="button" class="btn btn-light" data-move="down" aria-label="Turunkan: {{ $item['label'] }}"><i class="bi bi-arrow-down" aria-hidden="true"></i></button>
                                    </span>
                                </li>
                            @endforeach
                        </ol>
                        <p class="visually-hidden" aria-live="polite" data-order-status></p>
                        @break

                    @default
                        <fieldset>
                            <legend class="visually-hidden">Pilih jawaban</legend>
                            <div class="vstack gap-2">
                                @foreach ($data['choices'] as $i => $choice)
                                    <div class="choice">
                                        <input class="btn-check" type="radio" name="option" id="opt-{{ $choice['id'] }}" value="{{ $choice['id'] }}" required>
                                        <label class="btn btn-outline-primary text-start w-100 choice-label" for="opt-{{ $choice['id'] }}">
                                            <span class="choice-key" aria-hidden="true">{{ chr(65 + $i) }}</span>{{ $choice['label'] }}
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                        </fieldset>
                @endswitch

                <div class="quiz-feedback mt-4 @if(! $feedback) d-none @endif @if($feedback) {{ $feedback['correct'] ? 'is-correct' : 'is-wrong' }} @endif" data-feedback role="status" aria-live="polite" tabindex="-1">
                    @if ($feedback)
                        <p class="fw-bold mb-1">{{ $feedback['message'] }}</p>
                        @if ($feedback['hint'])<p class="mb-1"><strong>Petunjuk:</strong> {{ $feedback['hint'] }}</p>@endif
                        @if ($feedback['explanation'])<p class="mb-0"><strong>Penjelasan:</strong> {{ $feedback['explanation'] }}</p>@endif
                    @endif
                </div>
                <div class="quiz-hint mt-3 d-none" data-hint-box role="status" aria-live="polite"></div>

                <div class="d-flex flex-wrap gap-2 mt-4">
                    <button type="submit" class="btn btn-primary btn-lg" data-submit>{{ $tries > 0 ? 'Coba lagi' : 'Periksa jawaban' }}</button>
                    @if ($quiz->show_hints)
                        <button type="button" class="btn btn-hint" data-hint><i class="bi bi-lightbulb me-1" aria-hidden="true"></i>Minta petunjuk</button>
                    @endif
                    <a href="{{ route('student.attempts.play', $attempt) }}" class="btn btn-success btn-lg d-none" data-next>Soal berikutnya <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i></a>
                </div>
            </form>
        </div>
    </div>
    <p class="small text-muted mt-3">Jawaban disimpan otomatis. Kamu boleh keluar dan melanjutkan nanti.</p>
</div>
@include('partials.assistant-widget', ['material' => $quiz->material, 'attemptId' => $attempt->id, 'questionId' => $question->id])
@endsection
