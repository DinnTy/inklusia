@extends('layouts.app')

@section('title', $material->exists ? 'Edit Materi' : 'Buat Materi')

@section('content')
<x-page-header :title="$material->exists ? 'Edit materi' : 'Buat materi'"
    subtitle="Sediakan beberapa format agar siswa dapat memilih sesuai preferensi belajarnya."
    :breadcrumbs="['Dashboard' => route('teacher.dashboard'), 'Materi saya' => route('teacher.materials.index'), ($material->exists ? 'Edit' : 'Baru') => null]" />

@include('learning.partials.form', [
    'action' => $material->exists ? route('teacher.materials.update', $material) : route('teacher.materials.store'),
    'method' => $material->exists ? 'PUT' : 'POST',
    'isAdmin' => false,
])
@endsection
