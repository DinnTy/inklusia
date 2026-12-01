@extends('layouts.app')

@section('title', 'Laporan '.$child->full_name)

@section('content')
@php $s = $summary['stats']; @endphp
<div class="d-print-none">
    <x-page-header :title="'Laporan perkembangan '.$child->displayName()" subtitle="Ringkasan dari data nyata di INKLUSIA. Gunakan tombol cetak untuk menyimpan sebagai PDF."
        :breadcrumbs="['Dashboard' => route('parent.dashboard'), $child->full_name => route('parent.children.show', $child), 'Perkembangan' => route('parent.children.progress', $child), 'Laporan' => null]">
        <form method="GET" class="d-flex gap-2 align-items-center">
            <label for="days" class="small fw-semibold">Periode</label>
            <select id="days" name="days" class="form-select form-select-sm w-auto" data-autosubmit>
                @foreach ([7 => '7 hari', 30 => '30 hari', 90 => '90 hari'] as $k => $v)<option value="{{ $k }}" @selected($days === $k)>{{ $v }}</option>@endforeach
            </select>
            <noscript><button class="btn btn-sm btn-light">Terapkan</button></noscript>
        </form>
        <button type="button" class="btn btn-primary" data-print><i class="bi bi-printer me-1" aria-hidden="true"></i>Cetak / simpan PDF</button>
    </x-page-header>
</div>

<article class="card report-sheet">
    <div class="card-body p-4 p-lg-5">
        <header class="d-flex justify-content-between flex-wrap gap-2 border-bottom pb-3 mb-4">
            <div>
                <p class="small text-muted mb-1">INKLUSIA — Laporan perkembangan belajar</p>
                <h1 class="h3 mb-1">{{ $child->full_name }}</h1>
                <p class="mb-0 small">{{ $child->levelLabel() }} {{ $child->grade }} · {{ $child->school?->name ?? 'Sekolah belum diisi' }}</p>
            </div>
            <div class="text-end small">
                <p class="mb-0">Periode: {{ $since->translatedFormat('d M Y') }} – {{ now()->translatedFormat('d M Y') }}</p>
                <p class="mb-0">Guru pendamping: {{ $child->teachers->pluck('name')->implode(', ') ?: '—' }}</p>
            </div>
        </header>

        <h2 class="h5">Ringkasan periode ini</h2>
        <table class="table table-sm mb-4">
            <tbody>
                <tr><th scope="row">Materi diselesaikan</th><td>{{ $completedInPeriod->count() }}</td></tr>
                <tr><th scope="row">Latihan diselesaikan</th><td>{{ $attemptsInPeriod->count() }}</td></tr>
                <tr><th scope="row">Waktu belajar tercatat</th><td>{{ $minutesInPeriod }} menit</td></tr>
                <tr><th scope="row">Hari aktif (28 hari terakhir)</th><td>{{ $s['active_days_28'] }} hari · konsistensi saat ini {{ $s['streak'] }} hari berturut-turut</td></tr>
                <tr><th scope="row">Target tercapai (total)</th><td>{{ $s['goals_achieved'] }}</td></tr>
            </tbody>
        </table>

        <h2 class="h5">Perkembangan kompetensi</h2>
        @if ($summary['masteries']->isEmpty())
            <p class="small text-muted">Belum ada data kompetensi.</p>
        @else
            <table class="table table-sm mb-4">
                <thead><tr><th scope="col">Kompetensi</th><th scope="col">Penguasaan</th><th scope="col">Tahap</th></tr></thead>
                <tbody>
                    @foreach ($summary['masteries'] as $m)
                        <tr><td>{{ $m->competency->name }} <span class="text-muted small">({{ $m->competency->subject }})</span></td><td>{{ $m->mastery }}%</td><td>{{ $m->stage()[1] }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <h2 class="h5">Target belajar</h2>
        <ul class="mb-4">
            @forelse ($summary['goals']->where('status', '!=', 'archived') as $g)
                <li>{{ $g->title }} — {{ $g->statusLabel() }}@if($g->target_date) (target {{ $g->target_date->translatedFormat('d M Y') }})@endif</li>
            @empty
                <li class="text-muted">Belum ada target.</li>
            @endforelse
        </ul>

        <h2 class="h5">Catatan guru pada periode ini</h2>
        @forelse ($notes as $n)
            <div class="mb-3">
                <p class="mb-0 fw-semibold">{{ $n->title }} <span class="small text-muted">· {{ $n->observed_on->translatedFormat('d M Y') }} · {{ $n->teacher?->name }} · {{ $n->levelLabel() }}</span></p>
                <p class="mb-0 small text-pre">{{ $n->note }}</p>
                @if ($n->next_steps)<p class="mb-0 small"><strong>Langkah berikutnya:</strong> {{ $n->next_steps }}</p>@endif
            </div>
        @empty
            <p class="small text-muted">Tidak ada catatan guru pada periode ini.</p>
        @endforelse

        <h2 class="h5 mt-4">Dukungan belajar di rumah</h2>
        <ul class="mb-4">
            @foreach ($homeSupport as $tip)
                <li>{{ $tip['text'] }} <span class="small text-muted">({{ $tip['source'] === 'teacher' ? 'saran '.($tip['by'] ?? 'guru') : 'saran otomatis' }})</span></li>
            @endforeach
        </ul>

        <p class="small text-muted border-top pt-3 mb-0">Laporan ini membandingkan anak dengan perkembangannya sendiri, bukan dengan siswa lain, dan tidak berisi diagnosis apa pun. Dibuat {{ now()->translatedFormat('d F Y, H:i') }}.</p>
    </div>
</article>
@endsection
