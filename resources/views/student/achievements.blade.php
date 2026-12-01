@extends('layouts.app')

@section('title', 'Pencapaianku')

@section('content')
<x-page-header title="Pencapaianku" subtitle="Poin dan lencana menghargai usahamu — bukan untuk dibandingkan dengan teman."
    :breadcrumbs="['Beranda' => route('student.dashboard'), 'Pencapaian' => null]" />

<div class="row g-3 mb-4">
    <div class="col-sm-4"><x-stat-card icon="bi-gem" label="Total poin usaha" :value="$points" tone="sun" /></div>
    <div class="col-sm-4"><x-stat-card icon="bi-award" label="Lencana diraih" :value="$owned->count().' / '.$achievements->count()" tone="lilac" /></div>
    <div class="col-sm-4"><x-stat-card icon="bi-fire" label="Hari berturut-turut" :value="$streak" tone="peach" /></div>
</div>

<h2 class="h5">Lencana</h2>
<div class="row g-3 mb-4">
    @foreach ($achievements as $a)
        @php $got = $owned->get($a->id); $now = min($a->criteria_value, $progress[$a->criteria_type] ?? 0); @endphp
        <div class="col-sm-6 col-lg-4 col-xl-3">
            <div class="card h-100 badge-card {{ $got ? 'earned' : 'locked' }}">
                <div class="card-body text-center">
                    <span class="badge-medal" aria-hidden="true"><i class="bi {{ $a->icon }}"></i></span>
                    <h3 class="h6 mt-2 mb-1">{{ $a->name }}</h3>
                    <p class="small text-muted mb-2">{{ $a->description }}</p>
                    @if ($got)
                        <span class="badge bg-success">Diraih {{ \Illuminate\Support\Carbon::parse($got->pivot->awarded_at)->translatedFormat('d M Y') }}</span>
                    @else
                        <div class="progress" style="height:8px" role="progressbar" aria-label="Kemajuan lencana {{ $a->name }}" aria-valuenow="{{ $now }}" aria-valuemin="0" aria-valuemax="{{ $a->criteria_value }}">
                            <div class="progress-bar" style="width: {{ round($now / max(1, $a->criteria_value) * 100) }}%"></div>
                        </div>
                        <span class="small text-muted">{{ $now }} / {{ $a->criteria_value }}</span>
                    @endif
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="card" style="max-width: 760px">
    <div class="card-header"><h2 class="h6 mb-0">Riwayat poin</h2></div>
    <ul class="list-group list-group-flush">
        @forelse ($history as $tx)
            <li class="list-group-item d-flex justify-content-between small"><span>{{ $tx->reason }}<span class="text-muted d-block">{{ $tx->created_at->diffForHumans() }}</span></span><strong class="text-success">+{{ $tx->points }}</strong></li>
        @empty
            <li class="list-group-item small text-muted">Belum ada poin. Selesaikan materi atau latihan pertamamu!</li>
        @endforelse
    </ul>
</div>
@endsection
