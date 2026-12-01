@extends('layouts.app')

@section('title', 'Kompetensi')

@section('content')
@php $c = $editing; @endphp
<x-page-header title="Kompetensi pembelajaran" subtitle="Kemampuan yang dikembangkan siswa. Hubungkan ke materi dan latihan agar perkembangan terukur."
    :breadcrumbs="['Dashboard' => route('dashboard'), 'Kompetensi' => null]" />

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><h2 class="h6 mb-0">{{ $c ? 'Edit kompetensi' : 'Tambah kompetensi' }}</h2></div>
            <form method="POST" action="{{ $c ? route('competencies.update', $c) : route('competencies.store') }}" class="card-body" novalidate>
                @csrf
                @if ($c) @method('PUT') @endif
                <x-form.input name="name" label="Nama kompetensi" :value="$c?->name" required placeholder="Contoh: Penjumlahan bilangan 1–100" />
                <div class="row">
                    <div class="col-6"><x-form.input name="code" label="Kode (opsional)" :value="$c?->code" placeholder="MAT-SD-01" /></div>
                    <div class="col-6"><x-form.select name="education_level" label="Jenjang" :options="\App\Support\EducationLevel::MATERIAL" :value="$c?->education_level ?? 'umum'" required /></div>
                </div>
                <x-form.input name="subject" label="Mata pelajaran" :value="$c?->subject" required list="subject-list" />
                <datalist id="subject-list">@foreach ($subjects as $s)<option value="{{ $s }}">@endforeach</datalist>
                <x-form.textarea name="description" label="Deskripsi" :value="$c?->description" rows="2" />
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Simpan</button>
                    @if ($c)<a href="{{ route('competencies.index') }}" class="btn btn-light">Batal</a>@endif
                </div>
            </form>
        </div>
    </div>
    <div class="col-lg-8">
        <form method="GET" class="card mb-3" role="search" aria-label="Cari kompetensi">
            <div class="card-body row g-2 align-items-end">
                <div class="col-md-6"><label for="q" class="form-label small fw-semibold">Cari</label><input type="search" id="q" name="q" value="{{ request('q') }}" class="form-control"></div>
                <div class="col-8 col-md-4"><label for="subject" class="form-label small fw-semibold">Mata pelajaran</label>
                    <select id="subject" name="subject" class="form-select"><option value="">Semua</option>@foreach ($subjects as $s)<option value="{{ $s }}" @selected(request('subject') === $s)>{{ $s }}</option>@endforeach</select></div>
                <div class="col-4 col-md-2 d-grid"><button class="btn btn-primary" data-no-spinner="1">Cari</button></div>
            </div>
        </form>
        <div class="card">
            @if ($competencies->isEmpty())
                <x-empty-state icon="bi-diagram-3" title="Belum ada kompetensi" message="Tambahkan kompetensi pertama di formulir samping." />
            @else
                <div class="table-responsive">
                    <table class="table mb-0 align-middle">
                        <caption class="visually-hidden">Daftar kompetensi</caption>
                        <thead class="table-light"><tr><th scope="col">Kompetensi</th><th scope="col">Mapel · jenjang</th><th scope="col">Dipakai</th><th scope="col" class="text-end">Aksi</th></tr></thead>
                        <tbody>
                            @foreach ($competencies as $item)
                                <tr>
                                    <td><span class="fw-semibold">{{ $item->name }}</span>@if($item->code)<div class="small text-muted">{{ $item->code }}</div>@endif</td>
                                    <td class="small">{{ $item->subject }}<br><span class="text-muted">{{ $item->levelLabel() }}</span></td>
                                    <td class="small">{{ $item->materials_count }} materi · {{ $item->quizzes_count }} latihan · {{ $item->masteries_count }} siswa</td>
                                    <td class="text-end text-nowrap">
                                        @if (auth()->user()->isAdmin() || $item->created_by === auth()->id())
                                            <a href="{{ route('competencies.index', ['edit' => $item->id]) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil" aria-hidden="true"></i><span class="visually-hidden">Edit {{ $item->name }}</span></a>
                                            <x-delete-button :action="route('competencies.destroy', $item)" :confirm="'Hapus kompetensi '.$item->name.'? Data penguasaan siswa untuk kompetensi ini ikut terhapus.'" />
                                        @else
                                            <span class="small text-muted">oleh {{ $item->creator?->name ?? 'sistem' }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
        <div class="mt-3">{{ $competencies->links() }}</div>
    </div>
</div>
@endsection
