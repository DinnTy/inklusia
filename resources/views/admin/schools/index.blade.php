@extends('layouts.app')

@section('title', 'Daftar Sekolah')

@section('content')
<x-page-header title="Daftar Sekolah" subtitle="Daftar sederhana untuk menghubungkan guru dan siswa dengan sekolahnya."
    :breadcrumbs="['Dashboard' => route('admin.dashboard'), 'Sekolah' => null]">
    <a href="{{ route('admin.schools.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Tambah sekolah</a>
</x-page-header>

<form method="GET" class="card mb-3" role="search" aria-label="Filter sekolah">
    <div class="card-body row g-2 align-items-end">
        <div class="col-md-6"><label for="q" class="form-label small fw-semibold">Nama / NPSN / kota</label><input type="search" id="q" name="q" value="{{ request('q') }}" class="form-control"></div>
        <div class="col-8 col-md-4"><label for="level" class="form-label small fw-semibold">Jenjang</label>
            <select id="level" name="level" class="form-select"><option value="">Semua</option>
                @foreach (\App\Support\EducationLevel::SCHOOL as $k => $v)<option value="{{ $k }}" @selected(request('level') === $k)>{{ $v }}</option>@endforeach
            </select></div>
        <div class="col-4 col-md-2 d-grid"><button type="submit" class="btn btn-primary" data-no-spinner="1">Filter</button></div>
    </div>
</form>

<div class="card">
    @if ($schools->isEmpty())
        <x-empty-state icon="bi-building" title="Belum ada data sekolah" message="Tambahkan sekolah agar guru dan siswa dapat dihubungkan dengan sekolahnya.">
            <a href="{{ route('admin.schools.create') }}" class="btn btn-primary">Tambah sekolah</a>
        </x-empty-state>
    @else
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <caption class="visually-hidden">Daftar sekolah</caption>
                <thead class="table-light"><tr><th scope="col">Sekolah</th><th scope="col">Jenjang</th><th scope="col">Lokasi</th><th scope="col">Guru / siswa</th><th scope="col" class="text-end">Aksi</th></tr></thead>
                <tbody>
                    @foreach ($schools as $school)
                        <tr>
                            <td><span class="fw-semibold">{{ $school->name }}</span>@if($school->npsn)<div class="small text-muted">NPSN {{ $school->npsn }}</div>@endif</td>
                            <td>{{ $school->levelLabel() }}</td>
                            <td class="small">{{ $school->city }}<br><span class="text-muted">{{ $school->province }}</span></td>
                            <td class="small">{{ $school->teachers_count }} / {{ $school->students_count }}</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('admin.schools.edit', $school) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil" aria-hidden="true"></i> Edit<span class="visually-hidden"> {{ $school->name }}</span></a>
                                <x-delete-button :action="route('admin.schools.destroy', $school)" :confirm="'Hapus '.$school->name.'? Relasi guru & siswa ke sekolah ini akan dikosongkan (profil tidak terhapus).'" />
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
<div class="mt-3">{{ $schools->links() }}</div>
@endsection
