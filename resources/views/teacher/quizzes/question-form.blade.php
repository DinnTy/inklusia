@extends('layouts.app')

@section('title', $question->exists ? 'Edit Soal' : 'Tambah Soal')

@section('content')
@php
    $type = old('type', $question->type);
    $flash = $quiz->isFlashcard();
    $rows = collect(old('options', $question->exists ? $question->options->map(fn ($o) => ['label' => $o->label, 'match_text' => $o->match_text])->all() : []))->values();
    $rows = $rows->concat(array_fill(0, max(0, 4 - $rows->count()), ['label' => '', 'match_text' => '']));
    $correct = old('correct', $question->exists ? ($type === 'true_false'
        ? ($question->options->firstWhere('label', 'Benar')?->is_correct ? 'true' : 'false')
        : (string) $question->options->search(fn ($o) => $o->is_correct)) : null);
@endphp
<x-page-header :title="($question->exists ? 'Edit ' : 'Tambah ').($flash ? 'kartu' : 'soal')" :subtitle="$quiz->title"
    :breadcrumbs="['Latihan' => route('quizzes.index'), $quiz->title => route('quizzes.show', $quiz), ($question->exists ? 'Edit' : 'Baru') => null]" />

<form method="POST" action="{{ $question->exists ? route('quizzes.questions.update', [$quiz, $question]) : route('quizzes.questions.store', $quiz) }}" class="card" style="max-width: 860px" novalidate data-question-form>
    @csrf
    @if ($question->exists) @method('PUT') @endif
    <div class="card-body">
        @if ($flash)
            <input type="hidden" name="type" value="flashcard">
            <x-form.textarea name="prompt" label="Sisi depan (pertanyaan/kata)" :value="$question->prompt" rows="2" required />
            <x-form.textarea name="explanation" label="Sisi belakang (jawaban/penjelasan)" :value="$question->explanation" rows="3" required />
            <x-form.input name="hint" label="Petunjuk (opsional)" :value="$question->hint" />
        @else
            <x-form.select name="type" label="Jenis soal" :options="collect(\App\Models\QuizQuestion::TYPES)->except('flashcard')->all()" :value="$type" required data-question-type />
            <x-form.textarea name="prompt" label="Pertanyaan" :value="$question->prompt" rows="3" required help="Satu pertanyaan, kalimat pendek. Siswa dapat mendengarkan soal dengan fitur suara." />

            <fieldset class="mb-3" data-type-block="true_false" @if($type !== 'true_false') hidden @endif>
                <legend class="fs-6 fw-semibold">Pernyataan ini…</legend>
                <div class="form-check form-check-inline"><input class="form-check-input" type="radio" name="correct" value="true" id="tf-true" @checked($correct === 'true')><label class="form-check-label" for="tf-true">Benar</label></div>
                <div class="form-check form-check-inline"><input class="form-check-input" type="radio" name="correct" value="false" id="tf-false" @checked($correct === 'false')><label class="form-check-label" for="tf-false">Salah</label></div>
                @error('correct')<div class="text-danger small">{{ $message }}</div>@enderror
            </fieldset>

            <fieldset class="mb-3" data-type-block="multiple_choice matching ordering" @if($type === 'true_false') hidden @endif>
                <legend class="fs-6 fw-semibold" data-legend-mc @if($type !== 'multiple_choice') hidden @endif>Pilihan jawaban (tandai yang benar)</legend>
                <legend class="fs-6 fw-semibold" data-legend-matching @if($type !== 'matching') hidden @endif>Pasangan (kiri ↔ kanan)</legend>
                <legend class="fs-6 fw-semibold" data-legend-ordering @if($type !== 'ordering') hidden @endif>Langkah/benda sesuai URUTAN YANG BENAR (akan diacak untuk siswa)</legend>
                @error('options')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
                @foreach ($rows as $i => $row)
                    <div class="row g-2 align-items-center mb-2">
                        <div class="col-auto" data-only="multiple_choice" @if($type !== 'multiple_choice') hidden @endif>
                            <input class="form-check-input" type="radio" name="correct" value="{{ $i }}" id="correct-{{ $i }}" @checked($type === 'multiple_choice' && (string) $correct === (string) $i)>
                            <label class="visually-hidden" for="correct-{{ $i }}">Pilihan {{ $i + 1 }} adalah jawaban benar</label>
                        </div>
                        <div class="col"><label class="visually-hidden" for="opt-{{ $i }}">Pilihan {{ $i + 1 }}</label><input type="text" class="form-control" id="opt-{{ $i }}" name="options[{{ $i }}][label]" value="{{ $row['label'] }}" maxlength="500" placeholder="{{ $i + 1 }}."></div>
                        <div class="col" data-only="matching" @if($type !== 'matching') hidden @endif><label class="visually-hidden" for="match-{{ $i }}">Pasangan untuk pilihan {{ $i + 1 }}</label><input type="text" class="form-control" id="match-{{ $i }}" name="options[{{ $i }}][match_text]" value="{{ $row['match_text'] }}" maxlength="500" placeholder="Pasangannya"></div>
                    </div>
                @endforeach
                <p class="small text-muted mb-0">Kosongkan baris yang tidak dipakai. Maksimal 8 baris — simpan untuk menambah baris kosong.</p>
            </fieldset>

            <x-form.textarea name="hint" label="Petunjuk" :value="$question->hint" rows="2" help="Menuntun siswa tanpa memberi jawaban. Muncul saat siswa meminta petunjuk atau setelah percobaan pertama belum tepat." />
            <x-form.textarea name="explanation" label="Penjelasan / pembahasan" :value="$question->explanation" rows="2" help="Ditampilkan setelah soal selesai dijawab." />
        @endif
        <x-form.input name="points" type="number" min="1" max="10" label="Bobot" :value="$question->points ?? 1" />
    </div>
    <div class="card-footer d-flex flex-wrap gap-2 justify-content-end">
        <a href="{{ route('quizzes.show', $quiz) }}" class="btn btn-light">Batal</a>
        @unless ($question->exists)<button type="submit" name="add_another" value="1" class="btn btn-outline-primary">Simpan & tambah lagi</button>@endunless
        <button type="submit" class="btn btn-primary">Simpan</button>
    </div>
</form>
@endsection
