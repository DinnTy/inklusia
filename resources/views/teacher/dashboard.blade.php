@extends('layouts.app')

@section('title', 'Dashboard Guru')

@section('content')
<x-hello-banner :title="'Halo, '.$teacher->name.'!'" tag="Ruang guru" illus="teacher" tone="lilac"
    :subtitle="($teacher->teacherProfile?->school?->name ?? 'Sekolah belum ditetapkan admin').' • Siapkan materi yang ramah untuk setiap cara belajar.'">
    <a href="{{ route('teacher.materials.create') }}" class="btn btn-sun"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Materi baru</a>
    <a href="{{ route('teacher.activities.create') }}" class="btn btn-light"><i class="bi bi-clipboard-plus me-1" aria-hidden="true"></i>Aktivitas baru</a>
</x-hello-banner>

<div class="row g-3 mb-4">
    <div class="col-6 col-xl"><x-stat-card icon="bi-people" label="Siswa ditugaskan" :value="$stats['students']" :href="route('teacher.students.index')" /></div>
    <div class="col-6 col-xl"><x-stat-card icon="bi-journal-richtext" label="Materi saya" :value="$stats['materials']" :href="route('teacher.materials.index')" /></div>
    <div class="col-6 col-xl"><x-stat-card icon="bi-clipboard-check" label="Aktivitas" :value="$stats['activities']" :href="route('teacher.activities.index')" /></div>
    <div class="col-6 col-xl"><x-stat-card icon="bi-inbox" label="Perlu ditinjau" :value="$stats['to_review']" :href="route('teacher.submissions.index', ['status' => 'submitted'])" /></div>
    <div class="col-12 col-xl"><x-stat-card icon="bi-chat-dots" label="Konsultasi aktif" :value="$stats['consultations']" :href="route('teacher.consultations.index')" /></div>
</div>

<div class="card mb-4" style="background:var(--tone-sun)">
    <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
        <h2 class="h6 mb-0"><i class="bi bi-hand-thumbs-up me-1" aria-hidden="true"></i>Siswa yang mungkin butuh dukungan</h2>
        <a href="{{ route('teacher.insight') }}" class="small fw-semibold">Analisis kompetensi lengkap</a>
    </div>
    <div class="card-body row g-3">
        <div class="col-md-6">
            <h3 class="small fw-bold text-uppercase text-muted">Kompetensi masih dilatih (&lt; 50%)</h3>
            <ul class="list-unstyled small mb-0">
                @forelse ($weak as $w)
                    <li class="py-1"><a href="{{ route('teacher.students.show', $w->student_profile_id) }}">{{ $w->student?->nickname ?? $w->student?->full_name }}</a> · {{ $w->competency?->name }} ({{ $w->mastery }}%)</li>
                @empty
                    <li class="text-muted">Tidak ada.</li>
                @endforelse
            </ul>
        </div>
        <div class="col-md-6">
            <h3 class="small fw-bold text-uppercase text-muted">Belum belajar 7 hari terakhir</h3>
            <ul class="list-unstyled small mb-0">
                @forelse ($inactive as $s)
                    <li class="py-1"><a href="{{ route('teacher.students.show', $s) }}">{{ $s->nickname ?? $s->full_name }}</a></li>
                @empty
                    <li class="text-muted">Semua siswa aktif.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-xl-7">
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="h6 mb-0">Siswa saya</h2><a href="{{ route('teacher.students.index') }}" class="small">Lihat semua</a>
            </div>
            @if ($students->isEmpty())
                <x-empty-state icon="bi-people" title="Belum ada siswa ditugaskan" message="Admin akan menugaskan siswa kepada Anda." />
            @else
                <ul class="list-group list-group-flush">
                    @foreach ($students as $s)
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <div>
                                <a href="{{ route('teacher.students.show', $s) }}" class="fw-semibold">{{ $s->full_name }}</a>
                                <div class="small text-muted">{{ $s->levelLabel() }} {{ $s->grade }} • {{ $s->pivot->subject ?? 'Pendamping' }}</div>
                            </div>
                            @if ($s->share_preferences_with_teacher && $s->preferredFormat)
                                <span class="badge badge-soft"><i class="bi {{ $s->preferredFormat->icon }} me-1" aria-hidden="true"></i>{{ $s->preferredFormat->name }}</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="h6 mb-0">Pengumpulan menunggu tinjauan</h2><a href="{{ route('teacher.submissions.index') }}" class="small">Semua pengumpulan</a>
            </div>
            <ul class="list-group list-group-flush">
                @forelse ($pendingSubmissions as $sub)
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <div><span class="fw-semibold">{{ $sub->student->full_name }}</span><div class="small text-muted">{{ $sub->activity->title }} • {{ $sub->submitted_at->diffForHumans() }}</div></div>
                        <a href="{{ route('teacher.submissions.edit', $sub) }}" class="btn btn-sm btn-primary">Tinjau</a>
                    </li>
                @empty
                    <li class="list-group-item small text-muted">Semua pengumpulan sudah ditinjau. Kerja bagus!</li>
                @endforelse
            </ul>
        </div>
    </div>
    <div class="col-xl-5">
        <div class="card mb-4">
            <div class="card-header"><h2 class="h6 mb-0">Konsultasi aktif</h2></div>
            <ul class="list-group list-group-flush">
                @forelse ($consultations as $c)
                    <li class="list-group-item">
                        <a href="{{ route('teacher.consultations.show', $c) }}" class="fw-semibold">{{ $c->subject }}</a>
                        <div class="small text-muted">{{ $c->parent->name }} • {{ $c->student->full_name }}</div>
                        @if ($c->scheduled_at)
                            <div class="small"><i class="bi bi-calendar-check me-1" aria-hidden="true"></i>{{ $c->scheduled_at->translatedFormat('d M Y H:i') }}</div>
                        @endif
                        <x-status-badge :status="$c->status" :label="$c->statusLabel()" class="mt-1" />
                    </li>
                @empty
                    <li class="list-group-item small text-muted">Tidak ada konsultasi aktif.</li>
                @endforelse
            </ul>
        </div>
        <div class="card">
            <div class="card-header"><h2 class="h6 mb-0">Batas waktu terdekat</h2></div>
            <ul class="list-group list-group-flush">
                @forelse ($upcoming as $a)
                    <li class="list-group-item">
                        <a href="{{ route('teacher.activities.show', $a) }}" class="fw-semibold">{{ $a->title }}</a>
                        <div class="small text-muted">{{ $a->due_at->translatedFormat('d M Y H:i') }} • {{ $a->submissions_count }}/{{ $a->students_count }} terkumpul</div>
                    </li>
                @empty
                    <li class="list-group-item small text-muted">Tidak ada aktivitas dengan batas waktu mendatang.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection
