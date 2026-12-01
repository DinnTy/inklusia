@extends('layouts.app')

@section('title', 'Beranda Belajar')

@section('content')
@php
    $name = $student->nickname ?? \Illuminate\Support\Str::before($student->full_name, ' ');
    $fav = $formatCodes ? \App\Services\Learning\RecommendationService::formatName($formatCodes[0]) : null;
@endphp

<x-hello-banner :title="'Halo, '.$name.'!'" tag="Waktunya belajar!" illus="reader" tone="sky"
    :subtitle="$fav ? 'Materi akan dibuka dengan format '.$fav.' lebih dulu. Kamu selalu bisa memilih format lain.' : 'Atur gaya belajarmu supaya rekomendasinya makin pas untukmu.'">
    <a href="{{ route('student.recommendations.index') }}" class="btn btn-sun"><i class="bi bi-stars me-1" aria-hidden="true"></i>Untukku hari ini</a>
    <a href="{{ route('student.path') }}" class="btn btn-light"><i class="bi bi-signpost-split me-1" aria-hidden="true"></i>Jalur belajarku</a>
    <a href="{{ route('student.today') }}" class="btn btn-light"><i class="bi bi-journal-check me-1" aria-hidden="true"></i>Ringkasan hari ini</a>
</x-hello-banner>

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3"><x-stat-card icon="bi-gem" label="Poin usaha" :value="$stats['points']" tone="sun" :href="route('student.achievements')" /></div>
    <div class="col-6 col-xl-3"><x-stat-card icon="bi-fire" label="Hari berturut-turut" :value="$stats['streak']" tone="peach" /></div>
    <div class="col-6 col-xl-3"><x-stat-card icon="bi-check2-circle" label="Materi selesai" :value="$stats['completed']" tone="mint" :href="route('student.progress')" /></div>
    <div class="col-6 col-xl-3"><x-stat-card icon="bi-award" label="Pencapaian" :value="$stats['achievements']" tone="lilac" :href="route('student.achievements')" :hint="$latestAchievement ? 'Terbaru: '.$latestAchievement->name : null" /></div>
</div>

<section class="mb-4" aria-labelledby="rec-title">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
        <h2 id="rec-title" class="h4 mb-0"><i class="bi bi-stars me-1" style="color:#e0a800" aria-hidden="true"></i>Untukku hari ini</h2>
        <div class="d-flex gap-2">
            <form method="POST" action="{{ route('student.recommendations.refresh') }}">@csrf<button class="btn btn-sm btn-light" data-no-spinner="1"><i class="bi bi-arrow-repeat me-1" aria-hidden="true"></i>Perbarui</button></form>
            <a href="{{ route('student.recommendations.index') }}" class="btn btn-sm btn-outline-primary">Lihat semua</a>
        </div>
    </div>
    @if ($recommendations->isEmpty())
        <div class="card"><x-empty-state illus="topic-book" title="Belum ada rekomendasi" message="Gurumu belum menerbitkan materi atau latihan untuk jenjangmu. Cek lagi nanti, ya!" /></div>
    @else
        <div class="row g-3">
            @foreach ($recommendations->take(3) as $rec)
                <div class="col-md-6 col-xl-4" data-reveal><x-recommendation-card :rec="$rec" /></div>
            @endforeach
        </div>
    @endif
</section>

<div class="row g-4">
    <div class="col-lg-7">
        @if ($continue->isNotEmpty())
            <div class="card mb-4">
                <div class="card-header"><h2 class="h6 mb-0"><i class="bi bi-play-circle me-1" aria-hidden="true"></i>Lanjutkan belajar</h2></div>
                <ul class="list-group list-group-flush">
                    @foreach ($continue as $p)
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span><a href="{{ route('learning.show', $p->material) }}" class="fw-semibold">{{ $p->material->title }}</a><span class="small text-muted d-block">{{ $p->material->subject }} · {{ max(1, (int) round($p->seconds_spent / 60)) }} menit</span></span>
                            <a href="{{ route('learning.show', $p->material) }}" class="btn btn-sm btn-primary" aria-label="Lanjutkan {{ $p->material->title }}"><i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="h6 mb-0"><i class="bi bi-calendar2-heart me-1" aria-hidden="true"></i>Tugas dari guru</h2>
                <a href="{{ route('student.activities.index') }}" class="small">Semua tugas</a>
            </div>
            <ul class="list-group list-group-flush">
                @forelse ($pending as $a)
                    <li class="list-group-item">
                        <a href="{{ route('student.activities.show', $a) }}" class="fw-semibold">{{ $a->title }}</a>
                        <span class="small text-muted d-block">{{ $a->due_at ? 'Sampai '.$a->due_at->translatedFormat('d M, H:i') : 'Kapan saja' }} · {{ $a->teacher->name }}
                            @if ($a->submissions->first()?->status === 'needs_revision') · <span class="text-danger">perlu perbaikan</span>@endif</span>
                    </li>
                @empty
                    <li class="list-group-item small text-muted">Semua tugas sudah kamu kirim. Kerja bagus!</li>
                @endforelse
            </ul>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="h6 mb-0"><i class="bi bi-bullseye me-1" aria-hidden="true"></i>Targetku</h2>
                <a href="{{ route('student.goals') }}" class="small">Kelola</a>
            </div>
            <ul class="list-group list-group-flush">
                @forelse ($goals as $goal)
                    @php $pct = $goal->progressPercent($masteryMap[$goal->competency_id] ?? null); @endphp
                    <li class="list-group-item">
                        <span class="fw-semibold">{{ $goal->title }}</span>
                        @if ($pct !== null)
                            <div class="progress mt-1" style="height:10px" role="progressbar" aria-label="Kemajuan {{ $goal->title }}" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar bg-success" style="width: {{ $pct }}%"></div></div>
                        @endif
                    </li>
                @empty
                    <li class="list-group-item small text-muted">Belum ada target. <a href="{{ route('student.goals') }}">Buat targetmu</a>.</li>
                @endforelse
            </ul>
        </div>
        <div class="card" style="background:var(--tone-sky)">
            <div class="card-body"><x-mascot-tip :tips="$tips" /></div>
        </div>
    </div>
</div>
@include('partials.assistant-widget', ['material' => null])
@endsection
