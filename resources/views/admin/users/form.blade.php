@extends('layouts.app')

@section('title', $user->exists ? 'Edit Pengguna' : 'Tambah Pengguna')

@section('content')
<x-page-header :title="$user->exists ? 'Edit pengguna' : 'Tambah pengguna'"
    :breadcrumbs="['Dashboard' => route('admin.dashboard'), 'Pengguna' => route('admin.users.index'), ($user->exists ? 'Edit' : 'Tambah') => null]" />

<div class="card" style="max-width: 820px">
    <div class="card-body">
        <form method="POST" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" novalidate>
            @csrf
            @if ($user->exists) @method('PUT') @endif
            <div class="row">
                <div class="col-md-6"><x-form.input name="name" label="Nama" :value="$user->name" required /></div>
                <div class="col-md-6"><x-form.input name="email" type="email" label="Email" :value="$user->email" required /></div>
                <div class="col-md-6"><x-form.input name="phone" type="tel" label="Telepon" :value="$user->phone" /></div>
                <div class="col-md-3"><x-form.select name="role" label="Role" :options="$roles->pluck('name', 'slug')->all()" :value="$user->role?->slug ?? 'parent'" required data-toggle-target="#teacher-fields" data-toggle-value="teacher" /></div>
                <div class="col-md-3"><x-form.select name="status" label="Status" :options="['active' => 'Aktif', 'pending' => 'Menunggu', 'suspended' => 'Ditangguhkan']" :value="$user->status" required /></div>
            </div>

            <div id="teacher-fields" class="border rounded p-3 mb-3 bg-light">
                <h2 class="h6">Data guru</h2>
                <div class="row">
                    <div class="col-md-6"><x-form.select name="school_id" label="Sekolah" :options="$schools->pluck('name', 'id')->all()" :value="$user->teacherProfile?->school_id" placeholder="Belum ditetapkan" /></div>
                    <div class="col-md-6"><x-form.input name="specialization" label="Bidang keahlian" :value="$user->teacherProfile?->specialization" /></div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6"><x-form.input name="password" type="password" label="Kata sandi" :required="! $user->exists" autocomplete="new-password"
                    :help="$user->exists ? 'Kosongkan bila tidak ingin mengubah.' : 'Minimal 8 karakter, berisi huruf dan angka.'" /></div>
                <div class="col-md-6"><x-form.input name="password_confirmation" type="password" label="Ulangi kata sandi" :required="! $user->exists" autocomplete="new-password" /></div>
            </div>
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">Simpan</button>
                <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
