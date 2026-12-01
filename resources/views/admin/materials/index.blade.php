@extends('layouts.app')

@section('title', 'Manajemen Materi')

@section('content')
<x-page-header title="Manajemen Materi" subtitle="Admin mengelola materi publik. Materi khusus siswa dikelola oleh guru pembuatnya."
    :breadcrumbs="['Dashboard' => route('admin.dashboard'), 'Materi' => null]">
    <a href="{{ route('admin.materials.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Materi publik baru</a>
</x-page-header>

<form method="GET" class="card mb-3" role="search" aria-label="Filter materi">
    <div class="card-body row g-2 align-items-end">
        <div class="col-md-4"><label for="q" class="form-label small fw-semibold">Judul</label><input type="search" id="q" name="q" value="{{ request('q') }}" class="form-control"></div>
        <div class="col-6 col-md-3"><label for="category" class="form-label small fw-semibold">Kategori</label>
            <select id="category" name="category" class="form-select"><option value="">Semua</option>
                @foreach ($categories as $c)<option value="{{ $c->id }}" @selected(request('category') == $c->id)>{{ $c->name }}</option>@endforeach
            </select></div>
        <div class="col-6 col-md-3"><label for="visibility" class="form-label small fw-semibold">Visibilitas</label>
            <select id="visibility" name="visibility" class="form-select"><option value="">Semua</option>
                <option value="public" @selected(request('visibility') === 'public')>Publik</option>
                <option value="assigned" @selected(request('visibility') === 'assigned')>Khusus siswa</option>
            </select></div>
        <div class="col-md-2 d-grid"><button type="submit" class="btn btn-primary" data-no-spinner="1">Filter</button></div>
    </div>
</form>

<div class="card">
    @if ($materials->isEmpty())
        <x-empty-state icon="bi-journal" title="Belum ada materi" />
    @else
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <caption class="visually-hidden">Daftar materi</caption>
                <thead class="table-light"><tr><th scope="col">Materi</th><th scope="col">Pembuat</th><th scope="col">Format</th><th scope="col">Visibilitas</th><th scope="col">Status</th><th scope="col" class="text-end">Aksi</th></tr></thead>
                <tbody>
                    @foreach ($materials as $m)
                        <tr>
                            <td><a href="{{ route('learning.show', $m) }}" class="fw-semibold">{{ $m->title }}</a><div class="small text-muted">{{ $m->subject }} • {{ $m->levelLabel() }}</div></td>
                            <td class="small">{{ $m->author?->name ?? '—' }}</td>
                            <td class="small">{{ $m->formats->map(fn ($f) => $f->format->name)->join(', ') }}</td>
                            <td class="small">{{ $m->visibility === 'public' ? 'Publik' : 'Khusus ('.$m->students_count.' siswa)' }}</td>
                            <td><x-status-badge :status="$m->is_published ? 'active' : 'pending'" :label="$m->is_published ? 'Terbit' : 'Draf'" /></td>
                            <td class="text-end text-nowrap">
                                @can('update', $m)
                                    <form method="POST" action="{{ route('admin.materials.publish', $m) }}" class="d-inline">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-outline-secondary">{{ $m->is_published ? 'Sembunyikan' : 'Terbitkan' }}</button>
                                    </form>
                                    <a href="{{ route('admin.materials.edit', $m) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                    <x-delete-button :action="route('admin.materials.destroy', $m)" :confirm="'Hapus materi '.$m->title.' beserta seluruh file?'" />
                                @else
                                    <span class="small text-muted">Dikelola guru</span>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
<div class="mt-3">{{ $materials->links() }}</div>
@endsection
