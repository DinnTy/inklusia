@extends('layouts.app')

@section('title', 'Tinjau Pengumpulan')

@section('content')
<x-page-header title="Tinjau pengumpulan" :subtitle="$submission->student->full_name.' • '.$submission->activity->title"
    :breadcrumbs="['Dashboard' => route('teacher.dashboard'), 'Aktivitas' => route('teacher.activities.show', $submission->activity), 'Tinjau' => null]" />

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card mb-4">
            <div class="card-header"><h2 class="h6 mb-0">Jawaban siswa</h2></div>
            <div class="card-body">
                <p class="small text-muted">Dikirim {{ $submission->submitted_at->translatedFormat('d F Y, H:i') }}</p>
                @if ($submission->answer)
                    <div class="p-3 bg-light rounded text-pre">{{ $submission->answer }}</div>
                @endif
                @if ($submission->file_path)
                    <a href="{{ route('submissions.file', $submission) }}" class="btn btn-outline-primary mt-3"><i class="bi bi-paperclip me-1" aria-hidden="true"></i>Unduh lampiran: {{ $submission->original_name }}</a>
                @endif
            </div>
        </div>
        <div class="card">
            <div class="card-body">
                <h2 class="h6">Instruksi aktivitas</h2>
                <p class="small text-pre mb-0">{{ $submission->activity->instructions }}</p>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header"><h2 class="h6 mb-0">Umpan balik</h2></div>
            <div class="card-body">
                <form method="POST" action="{{ route('teacher.submissions.update', $submission) }}" novalidate>
                    @csrf
                    @method('PUT')
                    <x-form.select name="status" label="Status" :value="$submission->status === 'submitted' ? 'completed' : $submission->status" required
                        :options="['completed' => 'Selesai', 'needs_revision' => 'Perlu perbaikan']" />
                    <x-form.input name="score" type="number" label="Skor" :value="$submission->score" min="0" :max="$submission->activity->max_score"
                        :help="'Opsional. Maksimal '.$submission->activity->max_score.'.'" />
                    <x-form.textarea name="feedback" label="Umpan balik untuk siswa" :value="$submission->feedback" rows="5" required
                        help="Sampaikan apa yang sudah baik dan langkah selanjutnya dengan bahasa positif." />
                    <button type="submit" class="btn btn-primary w-100">Simpan & kirim umpan balik</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
