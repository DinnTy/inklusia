{{--
    Smart Progress Tracker (dipakai siswa, orang tua, guru).
    Variabel: $summary (ProgressSummary::for), $audience: student|parent|teacher
--}}
@php
    $s = $summary['stats'];
    $you = ($audience ?? 'student') === 'student';
@endphp
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3"><x-stat-card icon="bi-check2-circle" label="Materi selesai" :value="$s['materials_completed']" tone="mint" /></div>
    <div class="col-6 col-xl-3"><x-stat-card icon="bi-award" label="Kompetensi dikuasai" :value="$s['mastered']" tone="sun" :hint="$s['practicing'].' masih dilatih'" /></div>
    <div class="col-6 col-xl-3"><x-stat-card icon="bi-hourglass-split" label="Menit belajar" :value="$s['minutes_total']" tone="sky" :hint="$s['active_days_28'].' hari aktif (28 hari)'" /></div>
    <div class="col-6 col-xl-3"><x-stat-card icon="bi-fire" label="Hari berturut-turut" :value="$s['streak']" tone="peach" :hint="$s['points'].' poin usaha'" /></div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><h2 class="h6 mb-0"><i class="bi bi-bar-chart-steps me-1" aria-hidden="true"></i>Perkembangan kompetensi</h2></div>
            <div class="card-body">
                @forelse ($summary['masteries'] as $m)
                    <x-mastery-bar :name="$m->competency->name" :subject="$m->competency->subject" :value="$m->mastery" :evidence="$m->evidence_count" class="mb-3" />
                @empty
                    <x-empty-state icon="bi-bar-chart" title="Belum ada data kompetensi"
                        :message="$you ? 'Kerjakan latihan yang terhubung ke kompetensi, nanti perkembanganmu muncul di sini.' : 'Data muncul setelah siswa mengerjakan latihan berkompetensi atau guru mencatat perkembangan.'" />
                @endforelse
                @if ($summary['masteries']->isNotEmpty())
                    <p class="small text-muted mb-0">Penguasaan dihitung dari 5 latihan terakhir (70%) dan catatan guru (30%), dan baru disimpulkan setelah minimal {{ \App\Models\CompetencyMastery::MIN_EVIDENCE }} bukti. Setiap siswa dibandingkan dengan dirinya sendiri.</p>
                @endif
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><h2 class="h6 mb-0"><i class="bi bi-calendar-week me-1" aria-hidden="true"></i>Durasi & konsistensi belajar</h2></div>
            <div class="card-body">
                @if (array_sum($summary['charts']['minutes']['datasets'][0]['data']) > 0)
                    <div style="height:220px"><canvas role="img" aria-label="Grafik menit belajar per minggu. Data tersedia di tabel." data-chart="{{ json_encode($summary['charts']['minutes']) }}"></canvas></div>
                    <details class="mt-2"><summary class="small fw-semibold">Lihat data dalam tabel</summary>
                        <table class="table table-sm small mt-2"><caption class="visually-hidden">Menit belajar per minggu</caption>
                            <thead><tr><th scope="col">Minggu mulai</th><th scope="col">Menit</th></tr></thead>
                            <tbody>@foreach ($summary['charts']['minutes']['labels'] as $i => $l)<tr><th scope="row">{{ $l }}</th><td>{{ $summary['charts']['minutes']['datasets'][0]['data'][$i] }}</td></tr>@endforeach</tbody>
                        </table>
                    </details>
                @else
                    <x-empty-state icon="bi-hourglass" title="Belum ada durasi belajar" message="Durasi dihitung otomatis saat materi dibuka dan latihan dikerjakan." />
                @endif
                <div class="ik-week mt-3" aria-label="Hari aktif 14 hari terakhir">
                    @foreach (range(13, 0) as $d)
                        @php $date = now()->subDays($d); $on = $summary['activeDates']->contains($date->toDateString()); @endphp
                        <span class="ik-day {{ $on ? 'on' : '' }}" title="{{ $date->translatedFormat('l, d M') }}">
                            <span class="visually-hidden">{{ $date->translatedFormat('d M') }}: {{ $on ? 'belajar' : 'tidak ada aktivitas' }}</span>
                        </span>
                    @endforeach
                </div>
                <p class="small text-muted mb-0 mt-1">Kotak berwarna = hari ada aktivitas belajar (14 hari terakhir).</p>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><h2 class="h6 mb-0"><i class="bi bi-patch-check me-1" aria-hidden="true"></i>Hasil latihan</h2></div>
            <div class="card-body">
                @if (count($summary['charts']['quiz']['labels']) > 1)
                    <div style="height:200px" class="mb-3"><canvas role="img" aria-label="Grafik hasil latihan dari waktu ke waktu. Data tersedia di daftar." data-chart="{{ json_encode($summary['charts']['quiz']) }}"></canvas></div>
                @endif
                <ul class="list-unstyled mb-0">
                    @forelse ($summary['attempts']->take(6) as $a)
                        <li class="d-flex justify-content-between border-bottom py-2 small">
                            <span><i class="bi {{ $a->quiz?->type === 'flashcard' ? 'bi-card-heading' : 'bi-patch-question' }} me-1" aria-hidden="true"></i>{{ $a->quiz?->title }}
                                <span class="text-muted d-block">{{ $a->finished_at->translatedFormat('d M Y') }} · {{ max(1, (int) round($a->duration_seconds / 60)) }} menit @if($a->hints_used) · {{ $a->hints_used }} petunjuk @endif</span></span>
                            <span class="fw-bold">{{ $a->quiz?->type === 'flashcard' ? $a->correct_count.'/'.$a->total_count.' diingat' : $a->score_percent.'%' }}</span>
                        </li>
                    @empty
                        <li class="text-muted small">Belum ada latihan yang diselesaikan.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><h2 class="h6 mb-0"><i class="bi bi-journal-check me-1" aria-hidden="true"></i>Materi</h2></div>
            <div class="card-body">
                @if ($summary['inProgress']->isNotEmpty())
                    <h3 class="small fw-bold text-muted text-uppercase">Sedang dipelajari</h3>
                    <ul class="list-unstyled small mb-3">
                        @foreach ($summary['inProgress'] as $p)
                            <li class="py-1"><i class="bi bi-play-circle me-1 text-primary" aria-hidden="true"></i>{{ $p->material?->title }} <span class="text-muted">· {{ max(1, (int) round($p->seconds_spent / 60)) }} menit</span></li>
                        @endforeach
                    </ul>
                @endif
                <h3 class="small fw-bold text-muted text-uppercase">Sudah selesai</h3>
                <ul class="list-unstyled small mb-0">
                    @forelse ($summary['completed']->take(8) as $p)
                        <li class="py-1"><i class="bi bi-check-circle-fill me-1 text-success" aria-hidden="true"></i>{{ $p->material?->title }}
                            <span class="text-muted">· {{ $p->completed_at?->translatedFormat('d M') }}@if($p->times_completed > 1) · diulang {{ $p->times_completed }}×@endif</span></li>
                    @empty
                        <li class="text-muted">Belum ada materi yang ditandai selesai.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</div>
