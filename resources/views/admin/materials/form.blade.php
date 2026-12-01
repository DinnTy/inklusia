@extends('layouts.app')

@section('title', $material->exists ? 'Edit Materi' : 'Materi Publik Baru')

@section('content')
<x-page-header :title="$material->exists ? 'Edit materi publik' : 'Materi publik baru'"
    :breadcrumbs="['Dashboard' => route('admin.dashboard'), 'Materi' => route('admin.materials.index'), ($material->exists ? 'Edit' : 'Baru') => null]" />

@include('learning.partials.form', [
    'action' => $material->exists ? route('admin.materials.update', $material) : route('admin.materials.store'),
    'method' => $material->exists ? 'PUT' : 'POST',
    'isAdmin' => true,
    'students' => collect(),
])
@endsection
