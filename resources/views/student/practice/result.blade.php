@extends('layouts.app')

@section('title', 'Hasil: '.$quiz->title)

@section('content')
@php
    $passed = $quiz->isFlashcard() || $attempt->score_percent >= $quiz->passing_score;
    $headline = $quiz->isFlashcard()
        ? 'Kamu sudah mengingat '.$attempt->correct_count.' dari '.$attempt->total_count.' kartu.'
        : ($passed ? 'Hebat! Kamu sudah menguasai latihan ini.' : 'Kamu sudah berusaha. Setiap latihan membuatmu makin paham!');
@endphp
<x-page-header :title="'Hasil: '.$quiz->title" :breadcrumbs="['Beranda' => route('student.dashboard'), 'Latihan' => route('student.practice.index'), 'Hasil' => null]" />

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card text-center mb-4">
            <div class="card-body p-4">
                @unless ($quiz->isFlashcard())
                    <div class="ik-ring mx-auto mb-3" style="--p: {{ $attempt->score_percent }}" role="img" aria-label="Hasil {{ $attempt->score_percent }} persen"><span>{{ $attempt->score_percent }}%</span></div>
                @endunless
                <h2 class="h5">{{ $headline }}</h2>
                <p class="small text-muted mb-0">{{ $attempt->correct_count }} dari {{ $attempt->total_count }} {{ $quiz->isFlashcard() ? 'kartu diingat' : 'soal tepat' }} · {{ max(1, (int) round($attempt->duration_seconds / 60)) }} menit @if($attempt->hints_used) · {{ $attempt->hints_used }} petunjuk dipakai @endif</p>
                @if ($reward)
                    <div class="reward mt-3" role="status">
                        @if ($reward['points'])<p class="mb-1 fw-bold text-success"><i class="bi bi-gem me-1" aria-hidden="true"></i>+{{ $reward['points'] }} poin usaha</p>@endif
                        @if ($reward['mastery'] !== null)<p class="mb-1 small">Penguasaan {{ $quiz->competency?->name }} sekarang {{ $reward['mastery'] }}%.</p>@endif
                        @foreach ($reward['achievements'] as $ach)
                            <p class="mb-1"><span class="badge bg-warning text-dark"><i class="bi {{ $ach['icon'] }} me-1" aria-hidden="true"></i>Lencana baru: {{ $ach['name'] }}</span></p>
                        @endforeach
                    </div>
                @endif
                <div class="d-flex flex-wrap gap-2 justify-content-center mt-3">
                    <form method="POST" action="{{ route('student.practice.start', $quiz) }}">@csrf<button class="btn btn-outline-primary"><i class="bi bi-arrow-repeat me-1" aria-hidden="true"></i>Coba lagi</button></form>
                    <a href="{{ route('student.today') }}" class="btn btn-sun">Ringkasan belajar hari ini</a>
                </div>
            </div>
        </div>
        @if (! $passed && $quiz->material)
            <div class="alert alert-info small"><i class="bi bi-lightbulb me-1" aria-hidden="true"></i>Saran: baca lagi <a href="{{ route('learning.show', [$quiz->material, 'mode' => 'simple']) }}">"{{ $quiz->material->title }}"</a> (coba versi sederhana atau format lain), lalu ulangi latihan ini.</div>
        @endif
    </div>
    <div class="col-lg-7">
        @unless ($quiz->isFlashcard())
            <div class="card">
                <div class="card-header"><h2 class="h6 mb-0">Pembahasan</h2></div>
                <ol class="list-group list-group-flush list-group-numbered">
                    @foreach ($quiz->questions as $q)
                        @php $ans = $answers->get($q->id); @endphp
                        <li class="list-group-item">
                            <span class="fw-semibold">{{ $q->prompt }}</span>
                            <div class="small mt-1">
                                @if ($ans?->is_correct)
                                    <span class="text-success"><i class="bi bi-check-circle-fill me-1" aria-hidden="true"></i>Tepat</span>
                                @else
                                    <span class="text-warning-emphasis"><i class="bi bi-arrow-repeat me-1" aria-hidden="true"></i>Perlu dilatih lagi</span>
                                @endif
                                @if ($q->explanation)<p class="mb-0 mt-1 text-muted">{{ $q->explanation }}</p>@endif
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>
        @endunless
    </div>
</div>
@endsection
