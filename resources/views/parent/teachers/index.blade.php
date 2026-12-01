@extends('layouts.app')

@section('title', 'Guru Anak')

@section('content')
<x-page-header title="Guru yang terhubung" subtitle="Guru yang ditugaskan untuk mendampingi anak Anda."
    :breadcrumbs="['Dashboard' => route('parent.dashboard'), 'Guru' => null]" />

@if ($assignments->isEmpty())
    <x-empty-state icon="bi-person-video3" title="Belum ada guru yang terhubung"
        message="Admin akan menugaskan guru setelah profil anak dan sekolahnya terdaftar." />
@else
    <div class="row g-3">
        @foreach ($assignments as $teacherAssignments)
            @php $teacher = $teacherAssignments->first()->teacher; @endphp
            <div class="col-md-6 col-xl-4">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center gap-3 mb-2">
                            <span class="avatar" aria-hidden="true">{{ $teacher->initials() }}</span>
                            <div><h2 class="h6 mb-0">{{ $teacher->name }}</h2><div class="small text-muted">{{ $teacher->teacherProfile?->school?->name ?? '—' }}</div></div>
                        </div>
                        @if ($teacher->teacherProfile?->specialization)<p class="small mb-2">{{ $teacher->teacherProfile->specialization }}</p>@endif
                        <ul class="small list-unstyled mb-3">
                            @foreach ($teacherAssignments as $a)
                                <li><i class="bi bi-person me-1" aria-hidden="true"></i>{{ $a->student->full_name }} — {{ $a->subject ?? 'Pendamping' }}</li>
                            @endforeach
                        </ul>
                        <a href="{{ route('parent.consultations.create', ['teacher' => $teacher->id, 'child' => $teacherAssignments->first()->student_profile_id]) }}" class="btn btn-sm btn-primary">
                            <i class="bi bi-chat-dots me-1" aria-hidden="true"></i>Ajukan konsultasi
                        </a>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif
@endsection
