@extends('layouts.app')

@section('title', 'Riwayat Belajar')

@section('content')
<x-page-header title="Riwayat Belajar" :breadcrumbs="['Beranda' => route('student.dashboard'), 'Riwayat' => null]" />

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header"><h2 class="h6 mb-0">Materi yang dibuka</h2></div>
            <ul class="list-group list-group-flush">
                @forelse ($accessLogs as $log)
                    <li class="list-group-item d-flex justify-content-between">
                        <div><a href="{{ route('learning.show', $log->material) }}">{{ $log->material->title }}</a><div class="small text-muted">Format: {{ $log->format?->name ?? '—' }}</div></div>
                        <time class="small text-muted text-nowrap" datetime="{{ $log->accessed_at->toIso8601String() }}">{{ $log->accessed_at->translatedFormat('d M Y H:i') }}</time>
                    </li>
                @empty
                    <li class="list-group-item small text-muted">Belum ada riwayat.</li>
                @endforelse
            </ul>
        </div>
        <div class="mt-3">{{ $accessLogs->links() }}</div>
    </div>
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header"><h2 class="h6 mb-0">Tugas yang dikirim</h2></div>
            <ul class="list-group list-group-flush">
                @forelse ($submissions as $sub)
                    <li class="list-group-item d-flex justify-content-between gap-2">
                        <div><a href="{{ route('student.activities.show', $sub->learning_activity_id) }}">{{ $sub->activity->title }}</a><div class="small text-muted">{{ $sub->submitted_at->translatedFormat('d M Y H:i') }}</div></div>
                        <x-status-badge :status="$sub->status" :label="$sub->statusLabel()" class="align-self-center" />
                    </li>
                @empty
                    <li class="list-group-item small text-muted">Belum ada tugas yang dikirim.</li>
                @endforelse
            </ul>
        </div>
        <div class="mt-3">{{ $submissions->links() }}</div>
    </div>
</div>
@endsection
