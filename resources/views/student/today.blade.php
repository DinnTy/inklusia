@extends('layouts.app')

@section('title', 'Ringkasan Belajar Hari Ini')

@section('content')
@php $s = $session; @endphp
<x-page-header title="Ringkasan belajar hari ini" :subtitle="$s['day']->translatedFormat('l, d F Y')"
    :breadcrumbs="['Beranda' => route('student.dashboard'), 'Ringkasan hari ini' => null]" />

@if ($s['isEmpty'])
    <div class="card"><x-empty-state illus="reader" title="Belum ada kegiatan belajar hari ini" message="Buka satu materi atau coba satu latihan. Ringkasanmu akan muncul di sini.">
        <a href="{{ route('student.recommendations.index') }}" class="btn btn-sun">Lihat rekomendasi</a>
    </x-empty-state></div>
@else
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3"><x-stat-card icon="bi-journal-richtext" label="Materi dibuka" :value="$s['opened']->count()" tone="sky" /></div>
        <div class="col-6 col-lg-3"><x-stat-card icon="bi-check2-circle" label="Materi selesai" :value="$s['completed']->count()" tone="mint" /></div>
        <div class="col-6 col-lg-3"><x-stat-card icon="bi-controller" label="Latihan selesai" :value="$s['attempts']->count()" tone="sun" /></div>
        <div class="col-6 col-lg-3"><x-stat-card icon="bi-hourglass-split" label="Menit belajar" :value="$s['minutes']" tone="peach" :hint="'+'.$s['points'].' poin usaha'" /></div>
    </div>

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card mb-4">
                <div class="card-header"><h2 class="h6 mb-0"><i class="bi bi-journal-check me-1" aria-hidden="true"></i>Yang kamu pelajari</h2></div>
                <ul class="list-group list-group-flush small">
                    @foreach ($s['opened'] as $m)
                        <li class="list-group-item d-flex justify-content-between"><a href="{{ route('learning.show', $m) }}">{{ $m->title }}</a>
                            @if ($s['completed']->contains('id', $m->id))<span class="text-success fw-semibold">Selesai</span>@endif</li>
                    @endforeach
                    @foreach ($s['attempts'] as $a)
                        <li class="list-group-item d-flex justify-content-between"><a href="{{ route('student.attempts.result', $a) }}">{{ $a->quiz?->title }}</a>
                            <span class="fw-semibold">{{ $a->quiz?->type === 'flashcard' ? $a->correct_count.'/'.$a->total_count.' kartu' : $a->score_percent.'%' }}</span></li>
                    @endforeach
                </ul>
            </div>
            @if ($s['practiced']->isNotEmpty())
                <div class="card">
                    <div class="card-header"><h2 class="h6 mb-0"><i class="bi bi-bar-chart-steps me-1" aria-hidden="true"></i>Kompetensi yang dilatih</h2></div>
                    <div class="card-body">@foreach ($s['practiced'] as $c)<span class="badge badge-soft me-1 mb-1">{{ $c->name }}</span>@endforeach</div>
                </div>
            @endif
        </div>
        <div class="col-lg-6">
            <div class="card mb-4" style="background:var(--tone-mint)">
                <div class="card-body">
                    <h2 class="h6"><i class="bi bi-emoji-smile me-1" aria-hidden="true"></i>Tuntas di latihan hari ini</h2>
                    @forelse ($s['understood'] as $u)
                        <p class="mb-1">✓ {{ $u }}</p>
                    @empty
                        <p class="small mb-0">Selesaikan latihan untuk melihat bagian yang sudah kamu kuasai.</p>
                    @endforelse
                    @if ($s['toPractice']->isNotEmpty())
                        <h3 class="h6 mt-3">Bagus untuk dilatih lagi</h3>
                        @foreach ($s['toPractice'] as $t)<p class="mb-1">↻ {{ $t }}</p>@endforeach
                    @endif
                </div>
            </div>
            <div class="card">
                <div class="card-header"><h2 class="h6 mb-0"><i class="bi bi-stars me-1" aria-hidden="true"></i>Berikutnya</h2></div>
                <div class="card-body">
                    @forelse ($next as $rec)
                        <div class="mb-3"><x-recommendation-card :rec="$rec" /></div>
                    @empty
                        <p class="small text-muted mb-0">Belum ada rekomendasi baru.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endif
@endsection
