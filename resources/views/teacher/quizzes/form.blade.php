@extends('layouts.app')

@section('title', $quiz->exists ? 'Edit Latihan' : 'Buat Latihan')

@section('content')
@php $selectedStudents = collect(old('students', $quiz->exists ? $quiz->students->pluck('id')->all() : []))->map(fn ($v) => (int) $v)->all(); @endphp
<x-page-header :title="$quiz->exists ? 'Edit latihan' : ($quiz->type === 'flashcard' ? 'Buat flashcard' : 'Buat kuis / latihan')"
    :breadcrumbs="['Dashboard' => route('dashboard'), 'Latihan' => route('quizzes.index'), ($quiz->exists ? 'Edit' : 'Baru') => null]" />

<form method="POST" action="{{ $quiz->exists ? route('quizzes.update', $quiz) : route('quizzes.store') }}" novalidate>
    @csrf
    @if ($quiz->exists) @method('PUT') @endif
    <input type="hidden" name="type" value="{{ $quiz->type }}">
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-body">
                    <x-form.input name="title" label="Judul" :value="$quiz->title" required maxlength="180" />
                    <x-form.textarea name="description" label="Petunjuk pengerjaan" :value="$quiz->description" rows="2" help="Ditampilkan sebelum siswa mulai. Gunakan kalimat singkat." />
                    <div class="row">
                        <div class="col-md-4"><x-form.select name="education_level" label="Jenjang" :options="\App\Support\EducationLevel::MATERIAL" :value="$quiz->education_level" required /></div>
                        <div class="col-md-4"><x-form.select name="difficulty_level" label="Tingkat kesulitan" :options="\App\Support\EducationLevel::DIFFICULTY" :value="$quiz->difficulty_level" required /></div>
                        <div class="col-md-4"><x-form.input name="passing_score" type="number" min="10" max="100" label="Batas tuntas (%)" :value="$quiz->passing_score" required /></div>
                    </div>
                    <x-form.select name="competency_id" label="Kompetensi yang diukur" :options="$competencies->mapWithKeys(fn ($c) => [$c->id => $c->name.' — '.$c->subject])->all()" :value="$quiz->competency_id" placeholder="Tidak terkait kompetensi"
                        help="Hasil kuis memperbarui penguasaan kompetensi siswa dan dipakai mesin rekomendasi. Flashcard tidak memengaruhi penguasaan." />
                    <x-form.select name="learning_material_id" label="Materi terkait" :options="$materials->pluck('title', 'id')->all()" :value="$quiz->learning_material_id" placeholder="Tidak terkait materi"
                        help="Latihan direkomendasikan setelah siswa menyelesaikan materi ini." />
                    <x-form.checkbox name="show_hints" label="Izinkan siswa meminta petunjuk" :checked="$quiz->show_hints" />
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-header"><h2 class="h6 mb-0">Publikasi & akses</h2></div>
                <div class="card-body">
                    @if (auth()->user()->isAdmin())
                        <input type="hidden" name="visibility" value="public">
                        <p class="small text-muted">Latihan dari admin bersifat publik.</p>
                    @else
                        <x-form.select name="visibility" label="Siapa yang dapat mengerjakan?" :options="['assigned' => 'Siswa tertentu', 'public' => 'Semua siswa (publik)']" :value="$quiz->visibility" required />
                        <fieldset class="mb-3">
                            <legend class="fs-6 fw-semibold">Siswa</legend>
                            @forelse ($students as $s)
                                <div class="form-check"><input class="form-check-input" type="checkbox" name="students[]" value="{{ $s->id }}" id="qs-{{ $s->id }}" @checked(in_array($s->id, $selectedStudents, true))><label class="form-check-label" for="qs-{{ $s->id }}">{{ $s->full_name }}</label></div>
                            @empty
                                <p class="small text-muted mb-0">Belum ada siswa yang ditugaskan kepada Anda.</p>
                            @endforelse
                            @error('students')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        </fieldset>
                    @endif
                    <x-form.checkbox name="is_published" label="Terbitkan (siswa dapat mengerjakan)" :checked="$quiz->is_published" />
                </div>
            </div>
            <div class="d-grid gap-2">
                <button type="submit" class="btn btn-primary">{{ $quiz->exists ? 'Simpan perubahan' : 'Simpan & tambah soal' }}</button>
                <a href="{{ $quiz->exists ? route('quizzes.show', $quiz) : route('quizzes.index') }}" class="btn btn-light">Batal</a>
            </div>
        </div>
    </div>
</form>
@if ($quiz->exists)
    <div class="mt-4"><x-delete-button :action="route('quizzes.destroy', $quiz)" :confirm="'Hapus latihan '.$quiz->title.' beserta seluruh soal dan riwayat pengerjaannya?'" label="Hapus latihan" /></div>
@endif
@endsection
