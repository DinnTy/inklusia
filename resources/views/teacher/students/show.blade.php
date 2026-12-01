@extends('layouts.app')

@section('title', $student->full_name)

@section('content')
<x-page-header :title="$student->displayName()" :subtitle="$student->levelLabel().' '.$student->grade.' • '.($student->school?->name ?? 'Sekolah belum diisi')"
    :breadcrumbs="['Dashboard' => route('teacher.dashboard'), 'Siswa' => route('teacher.students.index'), $student->full_name => null]">
    <a href="{{ route('teacher.notes.create', $student) }}" class="btn btn-primary"><i class="bi bi-journal-plus me-1" aria-hidden="true"></i>Catatan perkembangan</a>
</x-page-header>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card mb-4">
            <div class="card-header"><h2 class="h6 mb-0">Preferensi belajar</h2></div>
            <div class="card-body">
                @if ($canSeePreferences)
                    <dl class="small mb-0">
                        <dt>Urutan format yang disukai</dt><dd>{{ collect($formatCodes)->map(fn ($c) => \App\Services\Learning\RecommendationService::formatName($c))->implode(' → ') ?: 'Belum diatur' }}</dd>
                        <dt>Penyajian</dt><dd>{{ collect([$student->prefers_simplified_text ? 'bahasa sederhana' : null, $student->prefers_step_by_step ? 'langkah bertahap' : null])->filter()->implode(', ') ?: '—' }} · kecepatan {{ \Illuminate\Support\Str::lower($student->paceLabel()) }}</dd>
                        <dt>Preferensi komunikasi</dt><dd class="text-pre">{{ $student->communication_preferences ?: '—' }}</dd>
                        <dt>Kebutuhan dukungan</dt>
                        <dd>
                            @forelse ($student->learningNeeds as $need)
                                <span class="badge badge-soft mb-1"><i class="bi {{ $need->icon }} me-1" aria-hidden="true"></i>{{ $need->name }}</span>
                            @empty
                                —
                            @endforelse
                        </dd>
                        <dt>Catatan dari orang tua</dt><dd class="text-pre mb-0">{{ $student->support_notes ?: '—' }}</dd>
                    </dl>
                    <p class="small text-muted mt-3 mb-0"><i class="bi bi-shield-check me-1" aria-hidden="true"></i>Dibagikan atas izin orang tua. Gunakan hanya untuk menyesuaikan pembelajaran.</p>
                @else
                    <div class="text-center py-3">
                        <i class="bi bi-lock fs-2 text-muted" aria-hidden="true"></i>
                        <p class="small text-muted mb-0">Orang tua belum mengizinkan preferensi belajar dibagikan kepada guru.</p>
                    </div>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h2 class="h6 mb-0">Riwayat akses materi</h2></div>
            <ul class="list-group list-group-flush">
                @forelse ($accessLogs as $log)
                    <li class="list-group-item small">
                        <a href="{{ route('learning.show', $log->material) }}">{{ $log->material->title }}</a>
                        <div class="text-muted">{{ $log->format?->name }} • {{ $log->accessed_at->diffForHumans() }}</div>
                    </li>
                @empty
                    <li class="list-group-item small text-muted">Belum ada riwayat akses.</li>
                @endforelse
            </ul>
        </div>
    </div>

    <div class="col-lg-8">
        @include('partials.progress-summary', ['summary' => $summary, 'audience' => 'teacher'])
        @include('partials.goals', ['student' => $student, 'goals' => $summary['goals'], 'masteryMap' => $summary['masteryMap'], 'competencies' => $competencies, 'canCreate' => true])
        <x-progress-chart :chart="$chart" title="Perkembangan {{ $student->nickname ?? $student->full_name }}" />

        <div class="card mb-4">
            <div class="card-header"><h2 class="h6 mb-0">Catatan perkembangan</h2></div>
            <div class="card-body">
                @forelse ($notes as $note)
                    <div class="timeline">
                        <div class="timeline-item">
                            <div class="d-flex flex-wrap justify-content-between gap-2">
                                <div>
                                    <strong>{{ $note->title }}</strong>
                                    <div class="small text-muted">{{ $note->observed_on->translatedFormat('d M Y') }} • {{ $note->subject }} • {{ $note->teacher?->name ?? '—' }}</div>
                                </div>
                                <span class="badge badge-soft align-self-start">{{ $note->levelLabel() }}</span>
                            </div>
                            <p class="small mb-1 mt-1 text-pre">{{ $note->note }}</p>
                            <div class="small text-muted">
                                Terlihat oleh: {{ collect([$note->visible_to_parent ? 'orang tua' : null, $note->visible_to_student ? 'siswa' : null])->filter()->join(', ') ?: 'hanya guru' }}
                            </div>
                            @if ($note->teacher_id === auth()->id())
                                <div class="mt-1 d-flex gap-2">
                                    <a href="{{ route('teacher.notes.edit', [$student, $note]) }}" class="btn btn-sm btn-link p-0">Edit</a>
                                    <x-delete-button :action="route('teacher.notes.destroy', [$student, $note])" label="Hapus" class="btn-link text-danger p-0 border-0" />
                                </div>
                            @endif
                        </div>
                    </div>
                @empty
                    <x-empty-state icon="bi-journal" title="Belum ada catatan" message="Tambahkan catatan perkembangan untuk memantau kemajuan siswa.">
                        <a href="{{ route('teacher.notes.create', $student) }}" class="btn btn-primary">Tambah catatan</a>
                    </x-empty-state>
                @endforelse
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h2 class="h6 mb-0">Pengumpulan tugas (aktivitas Anda)</h2></div>
            @if ($submissions->isEmpty())
                <div class="card-body small text-muted">Belum ada pengumpulan.</div>
            @else
                <div class="table-responsive">
                    <table class="table mb-0">
                        <caption class="visually-hidden">Pengumpulan tugas siswa</caption>
                        <thead class="table-light"><tr><th scope="col">Aktivitas</th><th scope="col">Dikirim</th><th scope="col">Status</th><th scope="col">Skor</th><th scope="col"></th></tr></thead>
                        <tbody>
                            @foreach ($submissions as $sub)
                                <tr>
                                    <td>{{ $sub->activity->title }}</td>
                                    <td class="small">{{ $sub->submitted_at->translatedFormat('d M Y') }}</td>
                                    <td><x-status-badge :status="$sub->status" :label="$sub->statusLabel()" /></td>
                                    <td>{{ $sub->score !== null ? $sub->score.'/'.$sub->activity->max_score : '—' }}</td>
                                    <td class="text-end"><a href="{{ route('teacher.submissions.edit', $sub) }}" class="btn btn-sm btn-outline-primary">Tinjau</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
