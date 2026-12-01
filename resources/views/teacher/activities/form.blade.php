@extends('layouts.app')

@section('title', $activity->exists ? 'Edit Aktivitas' : 'Aktivitas Baru')

@section('content')
@php
    $selected = collect(old('students', $activity->exists ? $activity->students->pluck('id')->all() : $students->pluck('id')->all()))->map(fn ($v) => (int) $v)->all();
@endphp
<x-page-header :title="$activity->exists ? 'Edit aktivitas' : 'Aktivitas baru'"
    :breadcrumbs="['Dashboard' => route('teacher.dashboard'), 'Aktivitas' => route('teacher.activities.index'), ($activity->exists ? 'Edit' : 'Baru') => null]" />

<form method="POST" action="{{ $activity->exists ? route('teacher.activities.update', $activity) : route('teacher.activities.store') }}" novalidate>
    @csrf
    @if ($activity->exists) @method('PUT') @endif
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body">
                    <x-form.input name="title" label="Judul aktivitas" :value="$activity->title" required maxlength="180" />
                    <x-form.textarea name="instructions" label="Instruksi" :value="$activity->instructions" rows="6" required
                        help="Tulis langkah demi langkah dengan kalimat singkat. Satu langkah per baris." />
                    <div class="row">
                        <div class="col-md-4"><x-form.select name="type" label="Jenis" :options="\App\Models\LearningActivity::TYPES" :value="$activity->type" required /></div>
                        <div class="col-md-4"><x-form.select name="response_format" label="Format jawaban" :options="\App\Models\LearningActivity::RESPONSE_FORMATS" :value="$activity->response_format" required /></div>
                        <div class="col-md-4"><x-form.input name="max_score" type="number" label="Skor maksimal" :value="$activity->max_score" required min="1" max="1000" /></div>
                    </div>
                    <div class="row">
                        <div class="col-md-6"><x-form.select name="learning_material_id" label="Materi terkait" :options="$materials->pluck('title', 'id')->all()" :value="$activity->learning_material_id" placeholder="Tidak terkait materi" /></div>
                        <div class="col-md-6"><x-form.input name="due_at" type="datetime-local" label="Batas waktu" :value="$activity->due_at?->format('Y-m-d\TH:i')" help="Opsional. Pertimbangkan waktu tambahan bila diperlukan siswa." /></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h2 class="h6 mb-0">Kirim ke siswa <span class="text-danger" aria-hidden="true">*</span></h2>
                    @if ($students->isNotEmpty())<button type="button" class="btn btn-sm btn-link p-0" data-check-all=".act-student">Pilih semua</button>@endif
                </div>
                <div class="card-body">
                    @forelse ($students as $s)
                        <div class="form-check mb-2">
                            <input class="form-check-input act-student" type="checkbox" name="students[]" value="{{ $s->id }}" id="as-{{ $s->id }}" @checked(in_array($s->id, $selected, true))>
                            <label class="form-check-label" for="as-{{ $s->id }}">{{ $s->full_name }} <span class="small text-muted">({{ $s->levelLabel() }})</span></label>
                        </div>
                    @empty
                        <p class="small text-muted mb-0">Belum ada siswa yang ditugaskan kepada Anda.</p>
                    @endforelse
                    @error('students')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>
            </div>
            <div class="d-grid gap-2">
                <button type="submit" class="btn btn-primary btn-lg" @disabled($students->isEmpty())>Simpan & kirim</button>
                <a href="{{ route('teacher.activities.index') }}" class="btn btn-outline-secondary">Batal</a>
            </div>
            <p class="small text-muted mt-2">Siswa dan orang tua akan menerima notifikasi aktivitas baru.</p>
        </div>
    </div>
</form>
@endsection
