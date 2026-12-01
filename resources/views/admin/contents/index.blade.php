@extends('layouts.app')

@section('title', 'Konten Landing Page')

@section('content')
<x-page-header title="Konten Landing Page" subtitle="Ubah teks yang tampil di halaman utama."
    :breadcrumbs="['Dashboard' => route('admin.dashboard'), 'Konten landing' => null]">
    <a href="{{ route('home') }}" target="_blank" rel="noopener" class="btn btn-outline-secondary"><i class="bi bi-box-arrow-up-right me-1" aria-hidden="true"></i>Lihat landing page</a>
</x-page-header>

<div class="row g-3">
    @foreach ($contents as $content)
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="badge badge-soft">{{ $content->label }}</span>
                        <x-status-badge :status="$content->is_active ? 'active' : 'suspended'" :label="$content->is_active ? 'Tampil' : 'Disembunyikan'" />
                    </div>
                    <h2 class="h6">{{ $content->title }}</h2>
                    <p class="small text-muted">{{ \Illuminate\Support\Str::limit($content->body, 180) }}</p>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="small text-muted">Diubah {{ $content->updated_at->diffForHumans() }}{{ $content->editor ? ' oleh '.$content->editor->name : '' }}</span>
                        <a href="{{ route('admin.contents.edit', $content) }}" class="btn btn-sm btn-outline-primary">Edit<span class="visually-hidden"> {{ $content->label }}</span></a>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>
@endsection
