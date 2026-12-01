@extends('layouts.app')

@section('title', 'Aktivitas Pembelajaran')

@section('content')
<x-page-header title="Aktivitas Pembelajaran" subtitle="Tugas, latihan, dan refleksi untuk siswa yang Anda dampingi."
    :breadcrumbs="['Dashboard' => route('teacher.dashboard'), 'Aktivitas' => null]">
    <a href="{{ route('teacher.activities.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Aktivitas baru</a>
</x-page-header>

@if ($activities->isEmpty())
    <x-empty-state icon="bi-clipboard-plus" title="Belum ada aktivitas" message="Buat aktivitas dan kirimkan ke siswa.">
        <a href="{{ route('teacher.activities.create') }}" class="btn btn-primary">Buat aktivitas</a>
    </x-empty-state>
@else
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <caption class="visually-hidden">Daftar aktivitas</caption>
                <thead class="table-light"><tr><th scope="col">Aktivitas</th><th scope="col">Jenis</th><th scope="col">Batas waktu</th><th scope="col">Terkumpul</th><th scope="col" class="text-end">Aksi</th></tr></thead>
                <tbody>
                    @foreach ($activities as $a)
                        <tr>
                            <td><a href="{{ route('teacher.activities.show', $a) }}" class="fw-semibold">{{ $a->title }}</a>
                                @if ($a->material)<div class="small text-muted">Materi: {{ $a->material->title }}</div>@endif</td>
                            <td>{{ $a->typeLabel() }}</td>
                            <td class="small">{{ $a->due_at?->translatedFormat('d M Y H:i') ?? 'Tanpa batas' }}
                                @if ($a->isOverdue())<span class="badge badge-rejected ms-1">Lewat</span>@endif</td>
                            <td>{{ $a->submissions_count }}/{{ $a->students_count }}
                                @if ($a->to_review_count)<span class="badge badge-pending ms-1">{{ $a->to_review_count }} perlu ditinjau</span>@endif</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('teacher.activities.edit', $a) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                <x-delete-button :action="route('teacher.activities.destroy', $a)" :confirm="'Hapus aktivitas '.$a->title.' beserta seluruh pengumpulan siswa?'" />
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-3">{{ $activities->links() }}</div>
@endif
@endsection
