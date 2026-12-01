@extends('layouts.app')

@section('title', 'Aktivitas Saya')

@section('content')
<x-hello-banner title="Aktivitas Saya" tag="Ayo kerjakan!" illus="clock" tone="sun"
    subtitle="Tugas, latihan, dan refleksi dari guru. Kerjakan pelan-pelan, kamu pasti bisa!" />

@if ($activities->isEmpty())
    <x-empty-state illus="clock" title="Belum ada aktivitas" message="Aktivitas dari guru akan muncul di sini." />
@else
    <div class="row g-3">
        @foreach ($activities as $a)
            @php $sub = $a->submissions->first(); @endphp
            <div class="col-md-6 col-xl-4">
                <div class="card card-hover h-100 tone-{{ \App\Support\Illustration::toneFor($a->title) }}" style="border-top:8px solid var(--tone-bg)">
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="badge badge-soft">{{ $a->typeLabel() }}</span>
                            @if ($sub)
                                <x-status-badge :status="$sub->status" :label="$sub->statusLabel()" />
                            @elseif ($a->isOverdue())
                                <span class="badge badge-rejected">Lewat batas</span>
                            @else
                                <span class="badge text-bg-light border">Belum dikerjakan</span>
                            @endif
                        </div>
                        <h2 class="h6"><a href="{{ route('student.activities.show', $a) }}" class="stretched-link text-reset text-decoration-none">{{ $a->title }}</a></h2>
                        <p class="small text-muted mb-0 mt-auto">{{ $a->teacher->name }}{{ $a->due_at ? ' • batas '.$a->due_at->translatedFormat('d M Y H:i') : '' }}</p>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
    <div class="mt-3">{{ $activities->links() }}</div>
@endif
@endsection
