@extends('layouts.app')

@section('title', 'Materi Saya')

@section('content')
<x-page-header title="Materi Saya" subtitle="Kelola materi pembelajaran dalam berbagai format."
    :breadcrumbs="['Dashboard' => route('teacher.dashboard'), 'Materi saya' => null]">
    <a href="{{ route('teacher.materials.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Buat materi</a>
</x-page-header>

<form method="GET" class="card mb-3" role="search" aria-label="Filter materi">
    <div class="card-body row g-2 align-items-end">
        <div class="col-md-5"><label for="q" class="form-label small fw-semibold">Judul</label><input type="search" id="q" name="q" value="{{ request('q') }}" class="form-control"></div>
        <div class="col-6 col-md-3"><label for="category" class="form-label small fw-semibold">Kategori</label>
            <select id="category" name="category" class="form-select"><option value="">Semua</option>
                @foreach ($categories as $c)<option value="{{ $c->id }}" @selected(request('category') == $c->id)>{{ $c->name }}</option>@endforeach
            </select></div>
        <div class="col-6 col-md-2"><label for="level" class="form-label small fw-semibold">Jenjang</label>
            <select id="level" name="level" class="form-select"><option value="">Semua</option>
                @foreach (\App\Support\EducationLevel::MATERIAL as $k => $v)<option value="{{ $k }}" @selected(request('level') === $k)>{{ $v }}</option>@endforeach
            </select></div>
        <div class="col-md-2 d-grid"><button type="submit" class="btn btn-primary" data-no-spinner="1">Filter</button></div>
    </div>
</form>

@if ($materials->isEmpty())
    <x-empty-state illus="teacher" title="Belum ada materi" message="Buat materi pertama Anda dan bagikan kepada siswa.">
        <a href="{{ route('teacher.materials.create') }}" class="btn btn-primary">Buat materi</a>
    </x-empty-state>
@else
    <div class="row g-3">
        @foreach ($materials as $m)
            <div class="col-md-6 col-xl-4">
                <x-material-card :material="$m">
                    <x-slot:actions>
                        <span class="small text-muted me-auto align-self-center">{{ $m->students_count }} siswa • {{ $m->access_logs_count }} akses</span>
                        <a href="{{ route('teacher.materials.edit', $m) }}" class="btn btn-sm btn-outline-primary">Edit<span class="visually-hidden"> {{ $m->title }}</span></a>
                        <x-delete-button :action="route('teacher.materials.destroy', $m)" :confirm="'Hapus materi '.$m->title.' beserta seluruh file?'" />
                    </x-slot:actions>
                </x-material-card>
            </div>
        @endforeach
    </div>
    <div class="mt-3">{{ $materials->links() }}</div>
@endif
@endsection
