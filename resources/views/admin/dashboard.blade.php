@extends('layouts.app')

@section('title', 'Dashboard Admin')

@section('content')
<x-hello-banner title="Dashboard Admin" tag="Pusat kendali" illus="board" tone="mint"
    subtitle="Ringkasan platform berdasarkan data aktual. Kelola pengguna, penugasan, dan kompetensi dari sini.">
    <a href="{{ route('admin.assignments.index') }}" class="btn btn-light"><i class="bi bi-diagram-3 me-1" aria-hidden="true"></i>Penugasan</a>
</x-hello-banner>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3"><x-stat-card icon="bi-people" label="Total pengguna" :value="$stats['users']" :href="route('admin.users.index')" :hint="$stats['pending_users'].' menunggu aktivasi'" /></div>
    <div class="col-sm-6 col-xl-3"><x-stat-card icon="bi-building" label="Sekolah" :value="$stats['schools']" :href="route('admin.schools.index')" hint="Daftar afiliasi guru & siswa" /></div>
    <div class="col-sm-6 col-xl-3"><x-stat-card icon="bi-journal-richtext" label="Materi" :value="$stats['materials']" :href="route('admin.materials.index')" :hint="$stats['materials_published'].' diterbitkan'" /></div>
    <div class="col-sm-6 col-xl-3"><x-stat-card icon="bi-person-hearts" label="Profil siswa" :value="$stats['students']" /></div>
    <div class="col-sm-6 col-xl-3"><x-stat-card icon="bi-clipboard-check" label="Aktivitas pembelajaran" :value="$stats['activities']" /></div>
    <div class="col-sm-6 col-xl-3"><x-stat-card icon="bi-inbox" label="Pengumpulan tugas" :value="$stats['submissions']" /></div>
    <div class="col-sm-6 col-xl-3"><x-stat-card icon="bi-eye" label="Akses materi" :value="$stats['material_access']" /></div>
    <div class="col-sm-6 col-xl-3"><x-stat-card icon="bi-chat-dots" label="Konsultasi" :value="$stats['consultations']" hint="Isi percakapan bersifat privat" /></div>
    <div class="col-sm-6 col-xl-3"><x-stat-card icon="bi-patch-question" label="Latihan interaktif" :value="$stats['quizzes']" :href="route('quizzes.index')" :hint="$stats['attempts'].' kali diselesaikan'" /></div>
    <div class="col-sm-6 col-xl-3"><x-stat-card icon="bi-bar-chart-steps" label="Kompetensi" :value="$stats['competencies']" :href="route('competencies.index')" /></div>
</div>

<div class="row g-4">
    <div class="col-xl-8">
        <div class="card h-100">
            <div class="card-header"><h2 class="h6 mb-0">Aktivitas platform 30 hari terakhir</h2></div>
            <div class="card-body">
                <div style="height: 320px">
                    <canvas role="img" aria-label="Grafik aktivitas harian platform 30 hari terakhir" data-chart="{{ json_encode($chart) }}"></canvas>
                </div>
                <details class="mt-3">
                    <summary class="small fw-semibold">Lihat data dalam tabel</summary>
                    <div class="table-responsive mt-2" style="max-height: 260px">
                        <table class="table table-sm small">
                            <thead><tr><th scope="col">Tanggal</th>@foreach ($chart['datasets'] as $ds)<th scope="col">{{ $ds['label'] }}</th>@endforeach</tr></thead>
                            <tbody>
                                @foreach ($chart['labels'] as $i => $label)
                                    <tr><th scope="row">{{ $label }}</th>@foreach ($chart['datasets'] as $ds)<td>{{ $ds['data'][$i] }}</td>@endforeach</tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </details>
            </div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="card mb-4">
            <div class="card-header"><h2 class="h6 mb-0">Pengguna per role</h2></div>
            <ul class="list-group list-group-flush">
                @foreach ($usersByRole as $role => $count)
                    <li class="list-group-item d-flex justify-content-between"><span>{{ $role }}</span><strong>{{ $count }}</strong></li>
                @endforeach
            </ul>
        </div>
        <div class="card">
            <div class="card-header"><h2 class="h6 mb-0">Sekolah per jenjang</h2></div>
            <ul class="list-group list-group-flush">
                @forelse ($schoolsByLevel as $level => $count)
                    <li class="list-group-item d-flex justify-content-between"><span>{{ \App\Support\EducationLevel::label($level) }}</span><strong>{{ $count }}</strong></li>
                @empty
                    <li class="list-group-item text-muted small">Belum ada data sekolah.</li>
                @endforelse
            </ul>
        </div>
    </div>

    <div class="col-12">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="h6 mb-0">Aktivitas sistem terbaru</h2>
                <a href="{{ route('admin.logs.index') }}" class="small">Laporan lengkap</a>
            </div>
            <ul class="list-group list-group-flush">
                @forelse ($recentLogs as $log)
                    <li class="list-group-item small">
                        <span class="badge badge-soft me-1">{{ $log->action }}</span>{{ $log->description }}
                        <div class="text-muted">{{ $log->user?->name ?? 'Sistem' }} • {{ $log->created_at?->diffForHumans() }}</div>
                    </li>
                @empty
                    <li class="list-group-item text-muted small">Belum ada aktivitas tercatat.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection
