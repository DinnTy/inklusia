@extends('layouts.app')

@section('title', $activity->title)

@section('content')
<x-page-header :title="$activity->title" :subtitle="$activity->typeLabel().' • '.($activity->due_at ? 'Batas '.$activity->due_at->translatedFormat('d M Y H:i') : 'Tanpa batas waktu')"
    :breadcrumbs="['Dashboard' => route('teacher.dashboard'), 'Aktivitas' => route('teacher.activities.index'), $activity->title => null]">
    <a href="{{ route('teacher.activities.edit', $activity) }}" class="btn btn-outline-primary"><i class="bi bi-pencil me-1" aria-hidden="true"></i>Edit</a>
</x-page-header>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card">
            <div class="card-body">
                <h2 class="h6">Instruksi</h2>
                <p class="text-pre">{{ $activity->instructions }}</p>
                <dl class="small mb-0">
                    <dt>Format jawaban</dt><dd>{{ \App\Models\LearningActivity::RESPONSE_FORMATS[$activity->response_format] }}</dd>
                    <dt>Skor maksimal</dt><dd>{{ $activity->max_score }}</dd>
                    <dt>Materi terkait</dt><dd>@if ($activity->material)<a href="{{ route('learning.show', $activity->material) }}">{{ $activity->material->title }}</a>@else — @endif</dd>
                </dl>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header"><h2 class="h6 mb-0">Status per siswa ({{ $submissions->count() }}/{{ $activity->students->count() }} terkumpul)</h2></div>
            <ul class="list-group list-group-flush">
                @forelse ($activity->students as $student)
                    @php $sub = $submissions->get($student->id); @endphp
                    <li class="list-group-item d-flex justify-content-between align-items-center gap-2">
                        <div>
                            <span class="fw-semibold">{{ $student->full_name }}</span>
                            <div class="small text-muted">{{ $sub ? 'Dikirim '.$sub->submitted_at->diffForHumans() : 'Belum mengumpulkan' }}</div>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            @if ($sub)
                                <x-status-badge :status="$sub->status" :label="$sub->statusLabel()" />
                                <a href="{{ route('teacher.submissions.edit', $sub) }}" class="btn btn-sm btn-primary">Tinjau</a>
                            @else
                                <span class="badge text-bg-light border">Menunggu</span>
                            @endif
                        </div>
                    </li>
                @empty
                    <li class="list-group-item small text-muted">Belum ada siswa yang menerima aktivitas ini.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection
