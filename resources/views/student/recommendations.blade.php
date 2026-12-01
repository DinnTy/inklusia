@extends('layouts.app')

@section('title', 'Untukku')

@section('content')
<x-page-header title="Untukku" subtitle="Rekomendasi materi dan latihan berdasarkan gaya belajar, kebutuhan, dan perkembanganmu."
    :breadcrumbs="['Beranda' => route('student.dashboard'), 'Untukku' => null]">
    <form method="POST" action="{{ route('student.recommendations.refresh') }}">@csrf<button class="btn btn-outline-primary" data-no-spinner="1"><i class="bi bi-arrow-repeat me-1" aria-hidden="true"></i>Perbarui rekomendasi</button></form>
    <a href="{{ route('student.learning-style.edit') }}" class="btn btn-light"><i class="bi bi-sliders me-1" aria-hidden="true"></i>Gaya belajarku</a>
</x-page-header>

<div class="alert alert-info small"><i class="bi bi-info-circle me-1" aria-hidden="true"></i>Rekomendasi tidak diacak. Setiap kartu menunjukkan alasannya. Kalau belum cocok, tekan "Lewati dulu" — kartu itu disembunyikan selama 7 hari.</div>

@if ($recommendations->isEmpty())
    <div class="card"><x-empty-state illus="topic-book" title="Belum ada rekomendasi" message="Materi dan latihan untuk jenjangmu akan muncul di sini setelah gurumu menerbitkannya." /></div>
@else
    <div class="row g-3">
        @foreach ($recommendations as $rec)
            <div class="col-md-6 col-xl-4"><x-recommendation-card :rec="$rec" /></div>
        @endforeach
    </div>
@endif
@endsection
