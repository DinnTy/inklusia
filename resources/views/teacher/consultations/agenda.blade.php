@extends('layouts.app')

@section('title', 'Jadwal Konsultasi')

@section('content')
<x-page-header title="Jadwal Konsultasi" subtitle="Kelola jadwal pertemuan dengan orang tua siswa."
    :breadcrumbs="['Dashboard' => route('teacher.dashboard'), 'Konsultasi' => route('teacher.consultations.index'), 'Jadwal' => null]" />

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header"><h2 class="h6 mb-0"><i class="bi bi-calendar-check me-1" aria-hidden="true"></i>Jadwal mendatang</h2></div>
            @if ($upcoming->isEmpty())
                <x-empty-state icon="bi-calendar" title="Belum ada jadwal" message="Tetapkan jadwal dari halaman detail konsultasi." />
            @else
                <ul class="list-group list-group-flush">
                    @foreach ($upcoming as $c)
                        <li class="list-group-item d-flex gap-3">
                            <div class="text-center flex-shrink-0" style="width: 64px">
                                <div class="fw-800 fs-4 lh-1">{{ $c->scheduled_at->format('d') }}</div>
                                <div class="small text-muted">{{ $c->scheduled_at->translatedFormat('M Y') }}</div>
                            </div>
                            <div class="min-w-0">
                                <a href="{{ route('teacher.consultations.show', $c) }}" class="fw-semibold">{{ $c->subject }}</a>
                                <div class="small text-muted">{{ $c->scheduled_at->translatedFormat('l, H:i') }} • {{ $c->meetingModeLabel() }}</div>
                                <div class="small">{{ $c->parent->name }} • {{ $c->student->full_name }}</div>
                                @if ($c->meeting_location)<div class="small text-break">{{ $c->meeting_location }}</div>@endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header"><h2 class="h6 mb-0"><i class="bi bi-hourglass-split me-1" aria-hidden="true"></i>Menunggu dijadwalkan</h2></div>
            <ul class="list-group list-group-flush">
                @forelse ($requests as $c)
                    <li class="list-group-item">
                        <a href="{{ route('teacher.consultations.show', $c) }}" class="fw-semibold">{{ $c->subject }}</a>
                        <div class="small text-muted">{{ $c->parent->name }} • {{ $c->student->full_name }}</div>
                        <div class="small">Usulan orang tua: {{ $c->preferred_at?->translatedFormat('d M Y H:i') ?? 'tidak ada' }}</div>
                    </li>
                @empty
                    <li class="list-group-item small text-muted">Semua konsultasi aktif sudah memiliki jadwal.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection
