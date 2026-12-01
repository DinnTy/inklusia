@extends('layouts.app')

@section('title', 'Latihan Interaktif')

@section('content')
<x-page-header title="Latihan interaktif" subtitle="Kuis, latihan bertahap, dan flashcard yang terhubung ke kompetensi."
    :breadcrumbs="['Dashboard' => route('dashboard'), 'Latihan' => null]">
    <a href="{{ route('quizzes.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Kuis / latihan</a>
    <a href="{{ route('quizzes.create', ['type' => 'flashcard']) }}" class="btn btn-outline-primary"><i class="bi bi-card-heading me-1" aria-hidden="true"></i>Flashcard</a>
</x-page-header>

<div class="card">
    @if ($quizzes->isEmpty())
        <x-empty-state icon="bi-patch-question" title="Belum ada latihan" message="Buat latihan pertama. Hubungkan ke kompetensi agar perkembangan siswa terukur.">
            <a href="{{ route('quizzes.create') }}" class="btn btn-primary">Buat latihan</a>
        </x-empty-state>
    @else
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <caption class="visually-hidden">Daftar latihan</caption>
                <thead class="table-light"><tr><th scope="col">Judul</th><th scope="col">Jenis</th><th scope="col">Kompetensi</th><th scope="col">Soal</th><th scope="col">Dikerjakan</th><th scope="col">Status</th><th scope="col" class="text-end">Aksi</th></tr></thead>
                <tbody>
                    @foreach ($quizzes as $quiz)
                        <tr>
                            <td><a href="{{ route('quizzes.show', $quiz) }}" class="fw-semibold">{{ $quiz->title }}</a>@if($quiz->material)<div class="small text-muted">{{ $quiz->material->title }}</div>@endif</td>
                            <td class="small">{{ $quiz->typeLabel() }}<br><span class="text-muted">{{ $quiz->difficultyLabel() }}</span></td>
                            <td class="small">{{ $quiz->competency?->name ?? '—' }}</td>
                            <td>{{ $quiz->questions_count }}</td>
                            <td>{{ $quiz->attempts_count }}×</td>
                            <td>@if($quiz->is_published)<span class="badge badge-verified">Terbit</span>@else<span class="badge badge-pending">Draf</span>@endif
                                <span class="small text-muted d-block">{{ $quiz->visibility === 'public' ? 'Publik' : 'Siswa tertentu' }}</span></td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('quizzes.results', $quiz) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-bar-chart" aria-hidden="true"></i><span class="visually-hidden">Hasil {{ $quiz->title }}</span></a>
                                <a href="{{ route('quizzes.edit', $quiz) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil" aria-hidden="true"></i><span class="visually-hidden">Edit {{ $quiz->title }}</span></a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
<div class="mt-3">{{ $quizzes->links() }}</div>
@endsection
