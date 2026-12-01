@extends('layouts.app')

@section('title', $activity->title)

@section('content')
<x-page-header :title="$activity->title" :subtitle="$activity->typeLabel().' dari '.$activity->teacher->name"
    :breadcrumbs="['Beranda' => route('student.dashboard'), 'Aktivitas' => route('student.activities.index'), $activity->title => null]" />

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="h6 mb-0">Petunjuk</h2>
                <button type="button" class="btn btn-sm btn-outline-primary" data-speak-target="#instructions" aria-pressed="false">
                    <i class="bi bi-volume-up me-1" aria-hidden="true"></i><span data-speak-label>Dengarkan teks</span>
                </button>
            </div>
            <div class="card-body">
                <div id="instructions" class="material-text">{{ $activity->instructions }}</div>
                <dl class="small mt-3 mb-0">
                    <dt>Batas waktu</dt><dd>{{ $activity->due_at?->translatedFormat('l, d F Y H:i') ?? 'Tidak ada batas waktu' }}</dd>
                    <dt>Cara menjawab</dt><dd>{{ \App\Models\LearningActivity::RESPONSE_FORMATS[$activity->response_format] }}</dd>
                    @if ($activity->material)
                        <dt>Materi</dt><dd><a href="{{ route('learning.show', $activity->material) }}">{{ $activity->material->title }}</a></dd>
                    @endif
                </dl>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        @if ($submission)
            <div class="card mb-4 {{ $submission->status === 'completed' ? 'border-success' : '' }}">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h2 class="h6 mb-0">Jawabanmu</h2>
                    <x-status-badge :status="$submission->status" :label="$submission->statusLabel()" />
                </div>
                <div class="card-body">
                    @if ($submission->answer)<div class="p-3 bg-light rounded text-pre mb-2">{{ $submission->answer }}</div>@endif
                    @if ($submission->file_path)<a href="{{ route('submissions.file', $submission) }}" class="small"><i class="bi bi-paperclip" aria-hidden="true"></i> {{ $submission->original_name }}</a>@endif
                    <p class="small text-muted mt-2 mb-0">Dikirim {{ $submission->submitted_at->translatedFormat('d M Y H:i') }}</p>
                    @if ($submission->feedback)
                        <div class="alert alert-info mt-3 mb-0" role="status">
                            <strong><i class="bi bi-chat-quote me-1" aria-hidden="true"></i>Umpan balik guru:</strong>
                            <p class="mb-0 text-pre">{{ $submission->feedback }}</p>
                            @if ($submission->score !== null)<p class="mb-0 mt-1"><strong>Skor:</strong> {{ $submission->score }} / {{ $activity->max_score }}</p>@endif
                        </div>
                    @endif
                </div>
            </div>
        @endif

        @if (! $submission || $submission->status !== 'completed')
            <div class="card">
                <div class="card-header"><h2 class="h6 mb-0">{{ $submission ? 'Kirim ulang jawaban' : 'Kirim jawaban' }}</h2></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('student.activities.submit', $activity) }}" enctype="multipart/form-data" novalidate>
                        @csrf
                        @if ($activity->response_format !== 'file')
                            <x-form.textarea name="answer" label="Jawaban" :value="$submission?->answer" rows="6" :required="$activity->response_format === 'text'" />
                        @endif
                        @if ($activity->response_format !== 'text')
                            <x-form.input name="file" type="file" label="Unggah file" :required="$activity->response_format === 'file'"
                                accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.mp3,.m4a,.mp4"
                                help="Foto, PDF, dokumen, atau rekaman suara/video. Maks 10 MB." />
                        @endif
                        <button type="submit" class="btn btn-primary btn-lg w-100"><i class="bi bi-send me-1" aria-hidden="true"></i>Kirim</button>
                    </form>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
