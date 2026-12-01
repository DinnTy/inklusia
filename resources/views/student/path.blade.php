@extends('layouts.app')

@section('title', 'Jalur Belajarku')

@section('content')
<x-page-header title="Jalur belajarku" subtitle="Langkah belajar per kompetensi, disusun dari targetmu, materi yang sudah selesai, dan hasil latihanmu."
    :breadcrumbs="['Beranda' => route('student.dashboard'), 'Jalur belajarku' => null]">
    <a href="{{ route('student.goals') }}" class="btn btn-outline-primary"><i class="bi bi-bullseye me-1" aria-hidden="true"></i>Atur target</a>
</x-page-header>

@if ($paths->isEmpty())
    <div class="card"><x-empty-state illus="topic-book" title="Jalur belajar belum tersedia" message="Jalur muncul setelah gurumu menghubungkan materi atau latihan dengan kompetensi." /></div>
@else
    <p class="small text-muted"><i class="bi bi-info-circle me-1" aria-hidden="true"></i>Langkah berikutnya dipilih dari tingkat kesulitan yang pas dengan penguasaanmu. Kamu tetap boleh membuka langkah mana pun.</p>
    <div class="vstack gap-3">
        @foreach ($paths as $i => $p)
            @php $c = $p['competency']; $pct = $p['steps']->count() ? (int) round($p['done'] / $p['steps']->count() * 100) : 0; @endphp
            <section class="card path-card tone-{{ $p['tone'] }}" aria-labelledby="path-{{ $c->id }}">
                <div class="card-body">
                    <div class="d-flex flex-wrap justify-content-between gap-2 align-items-start">
                        <div>
                            <h2 id="path-{{ $c->id }}" class="h5 mb-1">{{ $c->name }}</h2>
                            <p class="small text-muted mb-0">{{ $c->subject }}
                                @if ($p['goal']) · <i class="bi bi-bullseye" aria-hidden="true"></i> Target: {{ $p['goal'] }} @endif</p>
                        </div>
                        <span class="badge mastery-badge tone-{{ $p['tone'] }}">{{ $p['stageLabel'] }}@if($p['mastery'] !== null && $p['stage'] !== 'early') · {{ $p['mastery'] }}% @endif</span>
                    </div>

                    <div class="progress my-3" style="height:10px" role="progressbar" aria-label="Langkah selesai untuk {{ $c->name }}" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100">
                        <div class="progress-bar bg-success" style="width: {{ $pct }}%"></div>
                    </div>

                    @if ($p['next'])
                        @php $n = $p['next']; $url = $n['kind'] === 'material' ? route('learning.show', $n['slug']) : route('student.practice.show', $n['id']); @endphp
                        <div class="path-next d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                            <span><strong>Langkah berikutnya:</strong> {{ $n['title'] }}
                                <span class="small text-muted d-block">{{ $n['kind'] === 'material' ? 'Materi' : ($n['type'] === 'flashcard' ? 'Flashcard' : 'Latihan') }} · {{ \App\Support\EducationLevel::difficultyLabel($n['difficulty']) }}
                                    @if ($n['status'] === 'retry') · coba lagi untuk penguatan @elseif ($n['status'] === 'doing') · lanjutkan @endif</span></span>
                            <a href="{{ $url }}" class="btn btn-sun">Mulai <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i></a>
                        </div>
                    @else
                        <p class="small text-success fw-semibold mb-3"><i class="bi bi-check-circle-fill me-1" aria-hidden="true"></i>Semua langkah di jalur ini sudah selesai. Hebat!</p>
                    @endif

                    <details @if($i === 0) open @endif>
                        <summary class="small fw-semibold">Lihat semua langkah ({{ $p['done'] }}/{{ $p['steps']->count() }} selesai)</summary>
                        <ol class="path-steps mt-2 mb-0">
                            @foreach ($p['steps'] as $s)
                                @php $surl = $s['kind'] === 'material' ? route('learning.show', $s['slug']) : route('student.practice.show', $s['id']); @endphp
                                <li class="path-step is-{{ $s['status'] }}">
                                    <span class="path-dot" aria-hidden="true"><i class="bi {{ ['done' => 'bi-check-lg', 'doing' => 'bi-play-fill', 'retry' => 'bi-arrow-repeat', 'todo' => 'bi-circle'][$s['status']] }}"></i></span>
                                    <a href="{{ $surl }}">{{ $s['title'] }}</a>
                                    <span class="small text-muted">· {{ $s['kind'] === 'material' ? 'Materi' : 'Latihan' }} · {{ \App\Support\EducationLevel::difficultyLabel($s['difficulty']) }}
                                        @if (isset($s['best']) && $s['best'] !== null) · terbaik {{ $s['best'] }}% @endif</span>
                                    <span class="visually-hidden">Status: {{ ['done' => 'selesai', 'doing' => 'sedang dipelajari', 'retry' => 'perlu dicoba lagi', 'todo' => 'belum dimulai'][$s['status']] }}</span>
                                </li>
                            @endforeach
                        </ol>
                    </details>
                </div>
            </section>
        @endforeach
    </div>
@endif
@endsection
