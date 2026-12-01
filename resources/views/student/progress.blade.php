@extends('layouts.app')

@section('title', 'Perkembanganku')

@section('content')
<x-hello-banner title="Perkembanganku" tag="Terus bertumbuh!" illus="topic-growth" tone="mint"
    subtitle="Lihat seberapa jauh kamu sudah berkembang dibandingkan dirimu sebelumnya. Tidak ada peringkat — setiap langkah kecil itu berarti!" />

@if (! $allowed)
    <x-empty-state icon="bi-lock" title="Halaman perkembangan belum dibuka"
        message="Orang tua/walimu belum mengaktifkan izin melihat catatan perkembangan. Tanyakan kepada mereka bila ingin melihatnya." />
@else
    @include('partials.progress-summary', ['summary' => $summary, 'audience' => 'student'])
    <div class="row g-3 mb-4">
        <div class="col-md-6"><x-stat-card icon="bi-trophy" label="Tugas selesai" :value="$completed" /></div>
        <div class="col-md-6"><x-stat-card icon="bi-journal-check" label="Catatan dari guru" :value="$notes->count()" /></div>
    </div>
    <x-progress-chart :chart="$chart" title="Grafik perkembanganku" />
    <div class="card">
        <div class="card-header"><h2 class="h6 mb-0">Catatan dari guru</h2></div>
        <div class="card-body">
            @forelse ($notes as $note)
                <div class="timeline">
                    <div class="timeline-item">
                        <strong>{{ $note->title }}</strong> <span class="badge badge-soft ms-1">{{ $note->levelLabel() }}</span>
                        <div class="small text-muted">{{ $note->observed_on->translatedFormat('d M Y') }} • {{ $note->teacher?->name }}</div>
                        <p class="small mb-0 mt-1 text-pre">{{ $note->note }}</p>
                        @if ($note->next_steps)<p class="small mb-0 mt-1"><strong>Langkah berikutnya:</strong> {{ $note->next_steps }}</p>@endif
                    </div>
                </div>
            @empty
                <p class="small text-muted mb-0">Belum ada catatan yang dibagikan untukmu.</p>
            @endforelse
        </div>
    </div>
@endif
@endsection
