@extends('layouts.app')

@section('title', 'Materi Pembelajaran')

@section('content')
<x-hello-banner title="Perpustakaan Materi" tag="Smart Learning" illus="topic-book" tone="sun"
    subtitle="Materi tersedia dalam berbagai format dan dikelompokkan menurut kebutuhan belajar. Pilih yang paling nyaman untukmu.">
    @if (auth()->user()->isTeacher())
        <a href="{{ route('teacher.materials.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Buat materi</a>
    @elseif (auth()->user()->isAdmin())
        <a href="{{ route('admin.materials.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Materi publik</a>
    @endif
</x-hello-banner>

{{-- Pengelompokan materi berdasarkan kebutuhan dukungan belajar --}}
<section class="mb-4" aria-labelledby="need-groups">
    <h2 id="need-groups" class="h5 mb-2"><i class="bi bi-stars me-1" style="color:#e0a800" aria-hidden="true"></i>Kelompok materi berdasarkan kebutuhan belajar</h2>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('learning.index', array_filter(\Illuminate\Support\Arr::except($filters, 'need'))) }}"
           class="ik-chip {{ empty($filters['need']) ? 'active' : '' }}" @if(empty($filters['need'])) aria-current="true" @endif><i class="bi bi-grid" aria-hidden="true"></i>Semua</a>
        @foreach ($needs as $need)
            @php $activeNeed = (string) ($filters['need'] ?? '') === (string) $need->id; @endphp
            <a href="{{ route('learning.index', array_merge(array_filter($filters), ['need' => $need->id])) }}"
               class="ik-chip {{ $activeNeed ? 'active' : '' }}" @if($activeNeed) aria-current="true" @endif>
                <i class="bi {{ $need->icon }}" aria-hidden="true"></i>{{ $need->name }}
                <span class="count">{{ $need->materials_count }}</span>
                @if (in_array($need->id, $myNeedIds, true))<span class="visually-hidden">(sesuai profil)</span><i class="bi bi-star-fill ms-1 text-warning" aria-hidden="true" title="Sesuai profil"></i>@endif
            </a>
        @endforeach
    </div>
    @if ($myNeedIds)
        <p class="small text-muted mt-2 mb-0"><i class="bi bi-star-fill text-warning" aria-hidden="true"></i> = sesuai kebutuhan dukungan pada EduProfile.</p>
    @endif
</section>

<form method="GET" class="card mb-4" role="search" aria-label="Filter materi">
    @if (! empty($filters['need']))<input type="hidden" name="need" value="{{ $filters['need'] }}">@endif
    <div class="card-body row g-2 align-items-end">
        <div class="col-md-4">
            <label for="q" class="form-label fw-semibold small">Kata kunci</label>
            <input type="search" class="form-control" id="q" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Judul atau deskripsi">
        </div>
        <div class="col-6 col-md-2">
            <label for="subject" class="form-label fw-semibold small">Mata pelajaran</label>
            <select id="subject" name="subject" class="form-select">
                <option value="">Semua</option>
                @foreach ($subjects as $subject)
                    <option value="{{ $subject }}" @selected(($filters['subject'] ?? '') === $subject)>{{ $subject }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label for="level" class="form-label fw-semibold small">Jenjang</label>
            <select id="level" name="level" class="form-select">
                <option value="">Semua</option>
                @foreach ($levels as $key => $label)
                    <option value="{{ $key }}" @selected(($filters['level'] ?? '') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label for="category" class="form-label fw-semibold small">Kategori</label>
            <select id="category" name="category" class="form-select">
                <option value="">Semua</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((string) ($filters['category'] ?? '') === (string) $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label for="format" class="form-label fw-semibold small">Format</label>
            <select id="format" name="format" class="form-select">
                <option value="">Semua</option>
                @foreach ($formats as $format)
                    <option value="{{ $format->code }}" @selected(($filters['format'] ?? '') === $format->code)>{{ $format->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-12 d-flex gap-2 justify-content-end">
            <a href="{{ route('learning.index') }}" class="btn btn-outline-secondary">Reset</a>
            <button type="submit" class="btn btn-primary" data-no-spinner="1"><i class="bi bi-search me-1" aria-hidden="true"></i>Cari</button>
        </div>
    </div>
</form>

@if ($materials->isEmpty())
    <x-empty-state illus="reader" title="Belum ada materi"
        message="Belum ada materi yang dapat Anda akses dengan filter ini. Materi khusus akan muncul setelah guru membagikannya." />
@else
    <div class="row g-3">
        @foreach ($materials as $material)
            <div class="col-md-6 col-xl-4" data-reveal><x-material-card :material="$material" :status="$progressMap[$material->id] ?? null" /></div>
        @endforeach
    </div>
    <div class="mt-4">{{ $materials->links() }}</div>
@endif
@endsection
