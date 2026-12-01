@extends('layouts.app')

@section('title', $child->full_name)

@section('content')
<x-page-header :title="$child->displayName()" :subtitle="$child->levelLabel().' '.$child->grade"
    :breadcrumbs="['Dashboard' => route('parent.dashboard'), 'EduProfile' => route('parent.children.index'), $child->full_name => null]">
    <a href="{{ route('parent.children.progress', $child) }}" class="btn btn-primary"><i class="bi bi-graph-up me-1" aria-hidden="true"></i>Perkembangan</a>
    <a href="{{ route('parent.children.report', $child) }}" class="btn btn-outline-primary"><i class="bi bi-file-earmark-text me-1" aria-hidden="true"></i>Laporan</a>
    <a href="{{ route('parent.children.edit', $child) }}" class="btn btn-outline-primary"><i class="bi bi-pencil me-1" aria-hidden="true"></i>Edit</a>
</x-page-header>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card mb-4">
            <div class="card-header"><h2 class="h6 mb-0">Informasi dasar</h2></div>
            <div class="card-body">
                <dl class="row small mb-0">
                    <dt class="col-sm-5">Nama lengkap</dt><dd class="col-sm-7">{{ $child->full_name }}</dd>
                    <dt class="col-sm-5">Tanggal lahir</dt><dd class="col-sm-7">{{ $child->birth_date?->translatedFormat('d F Y') ?? '—' }}{{ $child->age() ? ' ('.$child->age().' tahun)' : '' }}</dd>
                    <dt class="col-sm-5">Jenjang / kelas</dt><dd class="col-sm-7">{{ $child->levelLabel() }} {{ $child->grade }}</dd>
                    <dt class="col-sm-5">Sekolah</dt><dd class="col-sm-7">{{ $child->school?->name ?? '—' }}</dd>
                    <dt class="col-sm-5">Akun login</dt><dd class="col-sm-7">{{ $child->account?->email ?? 'Belum dibuat' }}</dd>
                </dl>
            </div>
        </div>
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center"><h2 class="h6 mb-0">Gaya & preferensi belajar</h2><a href="{{ route('parent.children.edit', $child) }}" class="small">Ubah</a></div>
            <div class="card-body">
                <dl class="small mb-0">
                    <dt>Urutan format yang disukai</dt><dd>{{ collect($child->rankedFormatCodes())->map(fn ($c) => \App\Services\Learning\RecommendationService::formatName($c))->implode(' → ') ?: '—' }}</dd>
                    <dt>Penyajian</dt><dd>{{ collect([$child->prefers_simplified_text ? 'bahasa sederhana' : null, $child->prefers_step_by_step ? 'langkah demi langkah' : null])->filter()->implode(', ') ?: 'standar' }} · kecepatan {{ \Illuminate\Support\Str::lower($child->paceLabel()) }}</dd>
                    <dt>Preferensi komunikasi</dt><dd class="text-pre">{{ $child->communication_preferences ?: '—' }}</dd>
                    <dt>Kebutuhan dukungan</dt>
                    <dd>@forelse ($child->learningNeeds as $need)<span class="badge badge-soft me-1 mb-1">{{ $need->name }}</span>@empty — @endforelse</dd>
                    <dt>Catatan untuk guru</dt><dd class="text-pre mb-0">{{ $child->support_notes ?: '—' }}</dd>
                </dl>
                <p class="small text-muted mt-3 mb-0"><i class="bi bi-arrow-repeat me-1" aria-hidden="true"></i>Preferensi bukan label: anak juga dapat mengubah gaya belajarnya sendiri kapan saja dari akunnya.</p>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card mb-4">
            <div class="card-header"><h2 class="h6 mb-0">Persetujuan data</h2></div>
            <ul class="list-group list-group-flush small">
                <li class="list-group-item d-flex justify-content-between">Preferensi dibagikan ke guru <x-status-badge :status="$child->share_preferences_with_teacher ? 'active' : 'suspended'" :label="$child->share_preferences_with_teacher ? 'Ya' : 'Tidak'" /></li>
                <li class="list-group-item d-flex justify-content-between">Anak dapat melihat perkembangan <x-status-badge :status="$child->share_progress_with_student ? 'active' : 'suspended'" :label="$child->share_progress_with_student ? 'Ya' : 'Tidak'" /></li>
                <li class="list-group-item text-muted">Diperbarui {{ $child->consent_given_at?->translatedFormat('d F Y H:i') ?? '—' }}</li>
            </ul>
        </div>
        <div class="card mb-4">
            <div class="card-header"><h2 class="h6 mb-0">Guru yang ditugaskan</h2></div>
            <ul class="list-group list-group-flush">
                @forelse ($child->teachers as $teacher)
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <div><span class="fw-semibold">{{ $teacher->name }}</span><div class="small text-muted">{{ $teacher->pivot->subject ?? 'Pendamping' }} • {{ $teacher->teacherProfile?->school?->name }}</div></div>
                        <a href="{{ route('parent.consultations.create', ['child' => $child->id, 'teacher' => $teacher->id]) }}" class="btn btn-sm btn-outline-primary">Konsultasi</a>
                    </li>
                @empty
                    <li class="list-group-item small text-muted">Belum ada guru yang ditugaskan. Admin akan menghubungkan anak dengan guru di sekolahnya.</li>
                @endforelse
            </ul>
        </div>
        <div class="card border-danger">
            <div class="card-body">
                <h2 class="h6 text-danger">Hapus profil</h2>
                <p class="small">Menghapus profil akan menghapus seluruh data anak: preferensi, tugas, catatan perkembangan, riwayat, konsultasi, dan akun login siswa.</p>
                <x-delete-button :action="route('parent.children.destroy', $child)" label="Hapus profil & seluruh data"
                    :confirm="'Hapus profil '.$child->full_name.' beserta SELURUH data terkait? Tindakan ini permanen.'" />
            </div>
        </div>
    </div>
</div>
@endsection
