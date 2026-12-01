@extends('layouts.app')

@section('title', 'Dashboard Orang Tua')

@section('content')
<x-hello-banner
    :title="'Halo, '.auth()->user()->name.'!'"
    tag="Ruang orang tua"
    illus="family"
    tone="peach"
    subtitle="Pantau perkembangan belajar anak, atur izin data, dan tetap terhubung dengan guru."
>
    <a href="{{ route('parent.children.create') }}" class="btn btn-sun">
        <i class="bi bi-person-plus me-1" aria-hidden="true"></i>
        Tambah profil anak
    </a>
</x-hello-banner>

@if ($children->isEmpty())
    <div class="card mb-4">
        <x-empty-state
            illus="family"
            title="Mulai dengan membuat EduProfile anak"
            message="Profil anak membantu guru menyesuaikan cara penyampaian materi. Anda tetap mengendalikan data apa yang dibagikan."
        >
            <a href="{{ route('parent.children.create') }}" class="btn btn-primary">
                Buat profil anak
            </a>
        </x-empty-state>
    </div>
@else
    <h2 class="h5 mb-3">Anak saya</h2>

    <div class="row g-3 mb-4">
        @foreach ($children as $child)
            <div class="col-md-6 col-xl-4">
                <div class="card card-hover h-100 tone-{{ \App\Support\Illustration::toneFor($child->full_name) }}">

                    <div style="height:10px;background:var(--tone-bg);border-radius:20px 20px 0 0"></div>

                    <div class="card-body">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <span class="avatar" aria-hidden="true">
                                {{ mb_strtoupper(mb_substr($child->full_name, 0, 1)) }}
                            </span>

                            <div>
                                <h3 class="h6 mb-0">
                                    {{ $child->displayName() }}
                                </h3>

                                <div class="small text-muted">
                                    {{ $child->levelLabel() }} {{ $child->grade }}
                                </div>
                            </div>
                        </div>

                        <dl class="small row mb-3">
                            <dt class="col-5">Sekolah</dt>
                            <dd class="col-7">
                                {{ $child->school?->name ?? '—' }}
                            </dd>

                            <dt class="col-5">Gaya belajar</dt>
                            <dd class="col-7">
                                {{ collect($child->rankedFormatCodes())
                                    ->map(fn ($c) => \App\Services\Learning\RecommendationService::formatName($c))
                                    ->implode(' → ') ?: '—' }}
                            </dd>

                            <dt class="col-5">Minggu ini</dt>
                            <dd class="col-7">
                                {{ $child->week_completed }} materi selesai ·
                                {{ $child->week_attempts }} latihan
                            </dd>

                            <dt class="col-5">Guru</dt>
                            <dd class="col-7">
                                {{ $child->teachers->pluck('name')->join(', ') ?: 'Belum ada' }}
                            </dd>

                            <dt class="col-5">Aktivitas</dt>
                            <dd class="col-7">
                                {{ $child->submissions_count }}/{{ $child->activities_count }} dikumpulkan
                            </dd>
                        </dl>

                        <div class="d-flex flex-wrap gap-2">
                            <a
                                href="{{ route('parent.children.progress', $child) }}"
                                class="btn btn-sm btn-primary"
                            >
                                <i class="bi bi-graph-up me-1" aria-hidden="true"></i>
                                Perkembangan
                            </a>

                            <a
                                href="{{ route('parent.children.report', $child) }}"
                                class="btn btn-sm btn-outline-primary"
                            >
                                Laporan
                            </a>

                            <a
                                href="{{ route('parent.children.show', $child) }}"
                                class="btn btn-sm btn-light"
                            >
                                Profil
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif

<div class="row g-4">

    {{-- CATATAN PERKEMBANGAN --}}
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header">
                <h2 class="h6 mb-0">Catatan perkembangan terbaru</h2>
            </div>

            <ul class="list-group list-group-flush">
                @forelse ($recentNotes as $note)
                    <li class="list-group-item">
                        <div class="d-flex justify-content-between gap-2">
                            <strong class="small">
                                {{ $note->title }}
                            </strong>

                            <span class="badge badge-soft">
                                {{ $note->levelLabel() }}
                            </span>
                        </div>

                        <div class="small text-muted">
                            {{ $note->student?->full_name ?? 'Profil anak tidak tersedia' }}
                            •
                            {{ $note->teacher?->name ?? 'Guru belum ditentukan' }}
                            •
                            {{ $note->observed_on?->translatedFormat('d M Y') ?? 'Tanggal tidak tersedia' }}
                        </div>
                    </li>
                @empty
                    <li class="list-group-item small text-muted">
                        Belum ada catatan dari guru.
                    </li>
                @endforelse
            </ul>
        </div>
    </div>

    {{-- KONSULTASI --}}
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="h6 mb-0">Konsultasi</h2>

                <a href="{{ route('parent.consultations.create') }}" class="small">
                    Ajukan baru
                </a>
            </div>

            <ul class="list-group list-group-flush">
                @forelse ($consultations as $c)
                    <li class="list-group-item">
                        <a
                            href="{{ route('parent.consultations.show', $c) }}"
                            class="fw-semibold"
                        >
                            {{ $c->subject }}
                        </a>

                        <div class="small text-muted">
                            {{ $c->teacher?->name ?? 'Guru belum ditentukan' }}
                            •
                            {{ $c->student?->full_name ?? 'Profil anak tidak tersedia' }}
                        </div>

                        @if ($c->scheduled_at)
                            <div class="small">
                                <i class="bi bi-calendar-check me-1" aria-hidden="true"></i>
                                Jadwal:
                                {{ $c->scheduled_at->translatedFormat('l, d M Y H:i') }}
                            </div>
                        @endif

                        <x-status-badge
                            :status="$c->status"
                            :label="$c->statusLabel()"
                            class="mt-1"
                        />
                    </li>
                @empty
                    <li class="list-group-item small text-muted">
                        Belum ada konsultasi aktif.
                    </li>
                @endforelse
            </ul>
        </div>
    </div>

</div>
@endsection
