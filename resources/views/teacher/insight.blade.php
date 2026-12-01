@extends('layouts.app')

@section('title', 'Analisis Kompetensi')

@section('content')
@php $stages = ['mastered' => ['Dikuasai', 'mint'], 'developing' => ['Berkembang', 'sky'], 'practicing' => ['Perlu latihan', 'sun'], 'early' => ['Bukti belum cukup', 'lilac'], 'none' => ['Belum ada data', 'peach']]; @endphp
<x-page-header title="Analisis kompetensi" :subtitle="'Siswa yang Anda dampingi: '.$students->count().'. Disusun dari hasil latihan dan catatan perkembangan — bukan dari satu kuis saja.'"
    :breadcrumbs="['Dashboard' => route('teacher.dashboard'), 'Analisis kompetensi' => null]">
    <a href="{{ route('quizzes.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Buat latihan penguatan</a>
</x-page-header>

<div class="alert alert-info small"><i class="bi bi-info-circle me-1" aria-hidden="true"></i>
    Tahap baru disimpulkan setelah minimal {{ \App\Models\CompetencyMastery::MIN_EVIDENCE }} bukti (latihan berkompetensi atau catatan guru). Gunakan halaman ini sebagai titik awal diskusi, bukan label untuk siswa.</div>

@if ($rows->isEmpty())
    <div class="card"><x-empty-state icon="bi-clipboard2-pulse" title="Belum ada data kompetensi" message="Hubungkan materi dan latihan Anda dengan kompetensi, lalu tugaskan kepada siswa." /></div>
@else
    <div class="card mb-4">
        <div class="table-responsive">
            <table class="table mb-0 align-middle insight-table">
                <caption class="visually-hidden">Sebaran tahap penguasaan per kompetensi</caption>
                <thead class="table-light"><tr><th scope="col">Kompetensi</th>@foreach ($stages as [$label, $tone])<th scope="col" class="text-center small">{{ $label }}</th>@endforeach<th scope="col">Tindak lanjut yang disarankan</th></tr></thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr>
                            <th scope="row"><span class="fw-semibold">{{ $row['competency']->name }}</span><div class="small text-muted fw-normal">{{ $row['competency']->subject }} · {{ $row['competency']->materials_count }} materi · {{ $row['competency']->quizzes_count }} latihan</div></th>
                            @foreach ($stages as $key => [$label, $tone])
                                @php $list = $row['buckets'][$key]; @endphp
                                <td class="text-center">
                                    @if (count($list))
                                        <details class="insight-cell">
                                            <summary><span class="badge mastery-badge tone-{{ $tone }}">{{ count($list) }}</span><span class="visually-hidden"> siswa {{ $label }} — tampilkan nama</span></summary>
                                            <ul class="list-unstyled small text-start mt-1 mb-0">@foreach ($list as $st)<li><a href="{{ route('teacher.students.show', $st) }}">{{ $st->nickname ?? $st->full_name }}</a></li>@endforeach</ul>
                                        </details>
                                    @else
                                        <span class="text-muted" aria-label="0 siswa">0</span>
                                    @endif
                                </td>
                            @endforeach
                            <td class="small">@forelse ($row['actions'] as $act)<div class="mb-1">• {{ $act }}</div>@empty<span class="text-muted">—</span>@endforelse</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif

<div class="row g-4">
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header"><h2 class="h6 mb-0"><i class="bi bi-moon me-1" aria-hidden="true"></i>Belum belajar 7 hari terakhir</h2></div>
            <ul class="list-group list-group-flush small">
                @forelse ($inactive as $s)
                    <li class="list-group-item"><a href="{{ route('teacher.students.show', $s) }}">{{ $s->nickname ?? $s->full_name }}</a> — sapa siswa atau hubungi orang tua lewat konsultasi.</li>
                @empty
                    <li class="list-group-item text-muted">Semua siswa aktif dalam 7 hari terakhir.</li>
                @endforelse
            </ul>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header"><h2 class="h6 mb-0"><i class="bi bi-lightbulb me-1" aria-hidden="true"></i>Banyak memakai petunjuk (30 hari)</h2></div>
            <ul class="list-group list-group-flush small">
                @forelse ($hintHeavy as $a)
                    <li class="list-group-item">{{ $a->student?->nickname ?? $a->student?->full_name }} · {{ $a->quiz?->title }} · {{ $a->hints_used }} petunjuk — cek apakah petunjuk & materi sudah cukup jelas.</li>
                @empty
                    <li class="list-group-item text-muted">Tidak ada.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection
