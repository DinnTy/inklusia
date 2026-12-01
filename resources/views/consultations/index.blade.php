@extends('layouts.app')

@section('title', 'Konsultasi')

@section('content')
<x-page-header title="Teacher Connect — Konsultasi"
    :subtitle="$role === 'parent' ? 'Komunikasi privat dengan guru yang ditugaskan untuk anak Anda.' : 'Pengajuan konsultasi dari orang tua siswa yang Anda dampingi.'"
    :breadcrumbs="['Dashboard' => route('dashboard'), 'Konsultasi' => null]">
    @if ($role === 'parent')
        <a href="{{ route('parent.consultations.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Ajukan konsultasi</a>
    @else
        <a href="{{ route('teacher.consultations.agenda') }}" class="btn btn-outline-primary"><i class="bi bi-calendar-week me-1" aria-hidden="true"></i>Agenda jadwal</a>
    @endif
</x-page-header>

<ul class="nav nav-pills mb-3" aria-label="Filter status">
    @foreach (['' => 'Semua'] + \App\Models\Consultation::STATUSES as $key => $label)
        <li class="nav-item">
            <a class="nav-link @if(request('status', '') === $key) active @endif" @if(request('status', '') === $key) aria-current="page" @endif
               href="{{ route($role.'.consultations.index', $key ? ['status' => $key] : []) }}">{{ $label }}</a>
        </li>
    @endforeach
</ul>

@if ($consultations->isEmpty())
    <x-empty-state illus="topic-chat" title="Belum ada konsultasi"
        :message="$role === 'parent' ? 'Ajukan konsultasi kepada guru yang ditugaskan untuk anak Anda.' : 'Konsultasi dari orang tua akan tampil di sini.'">
        @if ($role === 'parent')
            <a href="{{ route('parent.consultations.create') }}" class="btn btn-primary">Ajukan konsultasi</a>
        @endif
    </x-empty-state>
@else
    <div class="list-group">
        @foreach ($consultations as $c)
            <a href="{{ route($role.'.consultations.show', $c) }}" class="list-group-item list-group-item-action py-3">
                <div class="d-flex justify-content-between flex-wrap gap-2">
                    <div class="min-w-0">
                        <div class="fw-semibold">{{ $c->subject }}</div>
                        <div class="small text-muted">
                            {{ $role === 'parent' ? 'Guru: '.$c->teacher->name : 'Orang tua: '.$c->parent->name }} • Siswa: {{ $c->student->full_name }}
                        </div>
                        @if ($c->latestMessage)
                            <div class="small text-truncate mt-1" style="max-width: 60ch">{{ $c->latestMessage->body }}</div>
                        @endif
                    </div>
                    <div class="text-end">
                        <x-status-badge :status="$c->status" :label="$c->statusLabel()" />
                        @if ($c->unread_count)
                            <span class="badge bg-danger ms-1">{{ $c->unread_count }} baru</span>
                        @endif
                        <div class="small text-muted mt-1">{{ $c->last_message_at?->diffForHumans() }}</div>
                        @if ($c->scheduled_at)
                            <div class="small mt-1"><i class="bi bi-calendar-check me-1" aria-hidden="true"></i>{{ $c->scheduled_at->translatedFormat('d M Y H:i') }}</div>
                        @endif
                    </div>
                </div>
            </a>
        @endforeach
    </div>
    <div class="mt-3">{{ $consultations->links() }}</div>
@endif
@endsection
