@extends('layouts.app')

@section('title', 'Hasil: '.$quiz->title)

@section('content')
<x-page-header :title="'Hasil: '.$quiz->title" subtitle="Hanya siswa yang ditugaskan kepada Anda yang ditampilkan."
    :breadcrumbs="['Latihan' => route('quizzes.index'), $quiz->title => route('quizzes.show', $quiz), 'Hasil' => null]" />

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header"><h2 class="h6 mb-0">Percobaan siswa</h2></div>
            @if ($attempts->isEmpty())
                <x-empty-state icon="bi-people" title="Belum ada yang mengerjakan" />
            @else
                <div class="table-responsive">
                    <table class="table mb-0 small align-middle">
                        <thead class="table-light"><tr><th scope="col">Siswa</th><th scope="col">Tanggal</th><th scope="col">Hasil</th><th scope="col">Petunjuk</th><th scope="col">Durasi</th></tr></thead>
                        <tbody>
                            @foreach ($attempts as $a)
                                <tr>
                                    <td>@if(auth()->user()->isTeacher())<a href="{{ route('teacher.students.show', $a->student_profile_id) }}">{{ $a->student?->full_name }}</a>@else{{ $a->student?->full_name }}@endif</td>
                                    <td>{{ $a->finished_at->translatedFormat('d M Y H:i') }}</td>
                                    <td><strong>{{ $quiz->isFlashcard() ? $a->correct_count.'/'.$a->total_count : $a->score_percent.'%' }}</strong></td>
                                    <td>{{ $a->hints_used }}</td>
                                    <td>{{ max(1, (int) round($a->duration_seconds / 60)) }} mnt</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
        <div class="mt-3">{{ $attempts->links() }}</div>
    </div>
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header"><h2 class="h6 mb-0">Analisis per soal</h2></div>
            <ul class="list-group list-group-flush small">
                @foreach ($perQuestion as $i => $row)
                    @php $pct = $row['total'] ? round($row['correct'] / $row['total'] * 100) : null; @endphp
                    <li class="list-group-item">
                        <span class="fw-semibold">{{ $i + 1 }}. {{ \Illuminate\Support\Str::limit($row['question']->prompt, 90) }}</span>
                        <div class="text-muted">{{ $pct === null ? 'Belum ada jawaban' : $pct.'% tepat dari '.$row['total'].' jawaban' }} @if($row['hints']) · {{ $row['hints'] }}× petunjuk @endif</div>
                        @if ($pct !== null && $pct < 50)<div class="text-warning-emphasis">Banyak siswa masih kesulitan — pertimbangkan menambah contoh di materi atau memperjelas petunjuk.</div>@endif
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
</div>
@endsection
