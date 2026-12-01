@extends('layouts.app')

@section('title', 'Gaya Belajarku')

@section('content')
<x-page-header title="Gaya belajarku" subtitle="Ceritakan cara belajar yang paling nyaman. Pilihanmu dipakai untuk menyusun rekomendasi."
    :breadcrumbs="['Beranda' => route('student.dashboard'), 'Gaya belajarku' => null]" />

<form method="POST" action="{{ route('student.learning-style.update') }}" class="card" style="max-width: 820px" novalidate>
    @csrf @method('PUT')
    <div class="card-body">
        @include('partials.learning-style-fields', ['formats' => $formats, 'ranks' => $ranks, 'profile' => $student, 'you' => true])
    </div>
    <div class="card-footer d-flex justify-content-end"><button type="submit" class="btn btn-primary">Simpan gaya belajarku</button></div>
</form>
<p class="small text-muted mt-3" style="max-width: 820px">Data lain di profilmu (nama, sekolah, izin data) diatur oleh orang tua/walimu.</p>
@endsection
