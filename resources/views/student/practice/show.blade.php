@extends('layouts.app')

@section('title', $quiz->title)

@section('content')
<x-page-header :title="$quiz->title" :subtitle="$quiz->typeLabel().' · '.$quiz->difficultyLabel().' · '.$quiz->questions_count.($quiz->isFlashcard() ? ' kartu' : ' soal')"
    :breadcrumbs="['Beranda' => route('student.dashboard'), 'Latihan' => route('student.practice.index'), $quiz->title => null]" />

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-body">
                @if ($quiz->description)<p class="lead" id="quiz-desc">{{ $quiz->description }}</p>@endif
                <ul class="small">
                    @if ($quiz->isFlashcard())
                        <li>Baca sisi depan kartu, coba ingat jawabannya, lalu balik kartunya.</li>
                        <li>Tandai "Sudah ingat" atau "Ulang lagi". Tidak ada nilai — ini untuk berlatih.</li>
                    @else
                        <li>Satu soal per layar. Tekan <strong>Dengarkan</strong> bila ingin soal dibacakan.</li>
                        <li>Kalau jawabanmu belum tepat, kamu mendapat petunjuk dan boleh mencoba sekali lagi.</li>
                        @if ($quiz->show_hints)<li>Butuh bantuan? Tekan <strong>Minta petunjuk</strong> kapan saja.</li>@endif
                        <li>Tidak ada batas waktu. Kerjakan dengan tenang.</li>
                    @endif
                </ul>
                @if ($quiz->material)
                    <p class="small mb-3"><i class="bi bi-journal-richtext me-1" aria-hidden="true"></i>Materi terkait: <a href="{{ route('learning.show', $quiz->material) }}">{{ $quiz->material->title }}</a></p>
                @endif
                <form method="POST" action="{{ route('student.practice.start', $quiz) }}">
                    @csrf
                    <button type="submit" class="btn btn-sun btn-lg"><i class="bi bi-play-fill me-1" aria-hidden="true"></i>{{ $open ? 'Lanjutkan latihan' : ($history->isNotEmpty() ? 'Coba lagi' : 'Mulai') }}</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header"><h2 class="h6 mb-0">Riwayat percobaanku</h2></div>
            <ul class="list-group list-group-flush small">
                @forelse ($history as $a)
                    <li class="list-group-item d-flex justify-content-between">
                        <a href="{{ route('student.attempts.result', $a) }}">{{ $a->finished_at->translatedFormat('d M Y, H:i') }}</a>
                        <strong>{{ $quiz->isFlashcard() ? $a->correct_count.'/'.$a->total_count.' diingat' : $a->score_percent.'%' }}</strong>
                    </li>
                @empty
                    <li class="list-group-item text-muted">Belum ada percobaan.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection
