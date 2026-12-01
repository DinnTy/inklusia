@extends('layouts.app')

@section('title', 'Perkembangan '.$child->full_name)

@section('content')
<x-page-header :title="'Perkembangan '.$child->displayName()" subtitle="Perkembangan dibandingkan dengan capaian anak sendiri dari waktu ke waktu."
    :breadcrumbs="['Dashboard' => route('parent.dashboard'), 'EduProfile' => route('parent.children.index'), $child->full_name => route('parent.children.show', $child), 'Perkembangan' => null]">
    <a href="{{ route('parent.children.report', $child) }}" class="btn btn-primary"><i class="bi bi-file-earmark-text me-1" aria-hidden="true"></i>Laporan perkembangan</a>
    <a href="{{ route('parent.consultations.create', ['child' => $child->id]) }}" class="btn btn-outline-primary"><i class="bi bi-chat-dots me-1" aria-hidden="true"></i>Hubungi guru</a>
</x-page-header>

@include('partials.progress-summary', ['summary' => $summary, 'audience' => 'parent'])

<div class="row g-4 mb-2">
    <div class="col-lg-6">
        <div class="card mb-4 h-100" style="background:var(--tone-mint)">
            <div class="card-header bg-transparent"><h2 class="h6 mb-0"><i class="bi bi-house-heart me-1" aria-hidden="true"></i>Dukungan belajar di rumah</h2></div>
            <ul class="list-group list-group-flush">
                @foreach ($homeSupport as $tip)
                    <li class="list-group-item bg-transparent small">{{ $tip['text'] }}
                        <span class="d-block text-muted">{{ $tip['source'] === 'teacher' ? 'Saran dari '.($tip['by'] ?? 'guru') : 'Saran otomatis dari data perkembangan' }}</span></li>
                @endforeach
            </ul>
        </div>
    </div>
    <div class="col-lg-6">
        @include('partials.goals', ['student' => $child, 'goals' => $summary['goals'], 'masteryMap' => $summary['masteryMap'], 'competencies' => $competencies, 'canCreate' => true])
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4"><x-stat-card icon="bi-clipboard" label="Aktivitas diberikan" :value="$completion['assigned']" /></div>
    <div class="col-md-4"><x-stat-card icon="bi-send-check" label="Sudah dikumpulkan" :value="$completion['submitted']" /></div>
    <div class="col-md-4"><x-stat-card icon="bi-patch-check" label="Selesai ditinjau" :value="$completion['completed']" /></div>
</div>

<x-progress-chart :chart="$chart" title="Grafik perkembangan" />

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card mb-4">
            <div class="card-header"><h2 class="h6 mb-0">Catatan guru</h2></div>
            <div class="card-body">
                @forelse ($notes as $note)
                    <div class="timeline">
                        <div class="timeline-item">
                            <div class="d-flex justify-content-between flex-wrap gap-2">
                                <strong>{{ $note->title }}</strong><span class="badge badge-soft">{{ $note->levelLabel() }}</span>
                            </div>
                            <div class="small text-muted">{{ $note->observed_on->translatedFormat('d M Y') }} • {{ $note->subject }} • {{ $note->teacher?->name }}</div>
                            <p class="small mb-0 mt-1 text-pre">{{ $note->note }}</p>
                            @if ($note->next_steps)<p class="small mb-0 mt-1"><strong>Langkah berikutnya:</strong> {{ $note->next_steps }}</p>@endif
                            @if ($note->home_support)<p class="small mb-0 mt-1"><strong>Di rumah:</strong> {{ $note->home_support }}</p>@endif
                        </div>
                    </div>
                @empty
                    <p class="small text-muted mb-0">Belum ada catatan perkembangan dari guru.</p>
                @endforelse
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card mb-4">
            <div class="card-header"><h2 class="h6 mb-0">Aktivitas & tugas</h2></div>
            <ul class="list-group list-group-flush">
                @forelse ($activities as $a)
                    @php $sub = $submissions->firstWhere('learning_activity_id', $a->id); @endphp
                    <li class="list-group-item">
                        <div class="d-flex justify-content-between gap-2">
                            <span class="fw-semibold small">{{ $a->title }}</span>
                            @if ($sub)
                                <x-status-badge :status="$sub->status" :label="$sub->statusLabel()" />
                            @else
                                <span class="badge text-bg-light border">Belum dikumpulkan</span>
                            @endif
                        </div>
                        <div class="small text-muted">{{ $a->teacher->name }}{{ $a->due_at ? ' • batas '.$a->due_at->translatedFormat('d M Y') : '' }}</div>
                        @if ($sub?->feedback)
                            <div class="small mt-1 p-2 bg-light rounded"><strong>Umpan balik:</strong> {{ $sub->feedback }}</div>
                        @endif
                    </li>
                @empty
                    <li class="list-group-item small text-muted">Belum ada aktivitas.</li>
                @endforelse
            </ul>
        </div>
        <div class="card">
            <div class="card-header"><h2 class="h6 mb-0">Riwayat akses materi</h2></div>
            <ul class="list-group list-group-flush">
                @forelse ($accessLogs as $log)
                    <li class="list-group-item small">{{ $log->material->title }}<div class="text-muted">{{ $log->format?->name }} • {{ $log->accessed_at->diffForHumans() }}</div></li>
                @empty
                    <li class="list-group-item small text-muted">Belum ada riwayat akses (riwayat tercatat saat anak membuka materi dengan akunnya).</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection
