@extends('layouts.app')

@section('title', 'Manajemen Pengguna')

@section('content')
<x-page-header title="Manajemen Pengguna" subtitle="Kelola akun, role, dan status akun."
    :breadcrumbs="['Dashboard' => route('admin.dashboard'), 'Pengguna' => null]">
    <a href="{{ route('admin.users.create') }}" class="btn btn-primary"><i class="bi bi-person-plus me-1" aria-hidden="true"></i>Tambah pengguna</a>
</x-page-header>

<form method="GET" class="card mb-3" role="search" aria-label="Filter pengguna">
    <div class="card-body row g-2 align-items-end">
        <div class="col-md-5"><label for="q" class="form-label small fw-semibold">Nama / email</label><input type="search" id="q" name="q" value="{{ request('q') }}" class="form-control"></div>
        <div class="col-6 col-md-3"><label for="role" class="form-label small fw-semibold">Role</label>
            <select id="role" name="role" class="form-select"><option value="">Semua role</option>
                @foreach ($roles as $role)<option value="{{ $role->slug }}" @selected(request('role') === $role->slug)>{{ $role->name }}</option>@endforeach
            </select></div>
        <div class="col-6 col-md-2"><label for="status" class="form-label small fw-semibold">Status</label>
            <select id="status" name="status" class="form-select"><option value="">Semua</option>
                @foreach (['active' => 'Aktif', 'pending' => 'Menunggu', 'suspended' => 'Ditangguhkan'] as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach
            </select></div>
        <div class="col-md-2 d-grid"><button type="submit" class="btn btn-primary" data-no-spinner="1">Filter</button></div>
    </div>
</form>

<div class="card">
    @if ($users->isEmpty())
        <x-empty-state icon="bi-people" title="Pengguna tidak ditemukan" />
    @else
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <caption class="visually-hidden">Daftar pengguna</caption>
                <thead class="table-light"><tr><th scope="col">Nama</th><th scope="col">Role</th><th scope="col">Status</th><th scope="col">Terakhir masuk</th><th scope="col" class="text-end">Aksi</th></tr></thead>
                <tbody>
                    @foreach ($users as $u)
                        <tr>
                            <td><div class="fw-semibold">{{ $u->name }}</div><div class="small text-muted">{{ $u->email }}</div></td>
                            <td>{{ $u->role->name }}</td>
                            <td><x-status-badge :status="$u->status" :label="['active' => 'Aktif', 'pending' => 'Menunggu', 'suspended' => 'Ditangguhkan'][$u->status]" /></td>
                            <td class="small">{{ $u->last_login_at?->diffForHumans() ?? '—' }}</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('admin.users.edit', $u) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil" aria-hidden="true"></i> Edit<span class="visually-hidden"> {{ $u->name }}</span></a>
                                @unless ($u->is(auth()->user()))
                                    <x-delete-button :action="route('admin.users.destroy', $u)" :confirm="'Hapus akun '.$u->email.'? Data milik akun ini (termasuk profil anak untuk orang tua) akan ikut terhapus.'" />
                                @endunless
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
<div class="mt-3">{{ $users->links() }}</div>
@endsection
