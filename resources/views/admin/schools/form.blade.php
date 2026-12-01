@extends('layouts.app')

@section('title', $school->exists ? 'Edit Sekolah' : 'Tambah Sekolah')

@section('content')
<x-page-header :title="$school->exists ? 'Edit '.$school->name : 'Tambah sekolah'"
    subtitle="Isi berdasarkan sumber resmi (mis. Dapodik atau surat sekolah)."
    :breadcrumbs="['Dashboard' => route('admin.dashboard'), 'Sekolah' => route('admin.schools.index'), ($school->exists ? 'Edit' : 'Tambah') => null]" />

<form method="POST" action="{{ $school->exists ? route('admin.schools.update', $school) : route('admin.schools.store') }}" novalidate>
    @csrf
    @if ($school->exists) @method('PUT') @endif
    <div class="card" style="max-width: 760px">
        <div class="card-body">
            <x-form.input name="name" label="Nama sekolah" :value="$school->name" required />
            <div class="row">
                <div class="col-md-6"><x-form.input name="npsn" label="NPSN" :value="$school->npsn" inputmode="numeric" maxlength="8" help="8 digit, opsional." /></div>
                <div class="col-md-6"><x-form.select name="education_level" label="Jenjang" :options="\App\Support\EducationLevel::SCHOOL" :value="$school->education_level" required placeholder="Pilih" /></div>
            </div>
            <x-form.input name="address" label="Alamat" :value="$school->address" help="Opsional." />
            <div class="row">
                <div class="col-md-6"><x-form.input name="city" label="Kota / kabupaten" :value="$school->city" required /></div>
                <div class="col-md-6"><x-form.input name="province" label="Provinsi" :value="$school->province" required /></div>
            </div>
        </div>
        <div class="card-footer d-flex gap-2 justify-content-end">
            <a href="{{ route('admin.schools.index') }}" class="btn btn-light">Batal</a>
            <button type="submit" class="btn btn-primary">Simpan</button>
        </div>
    </div>
</form>
@endsection
