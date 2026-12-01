@extends('layouts.app')

@section('title', 'Tanya Inko')

@section('content')
<x-page-header title="Tanya Inko" subtitle="Asisten belajar yang menjawab berdasarkan materi dari gurumu."
    :breadcrumbs="['Beranda' => route('student.dashboard'), 'Tanya Inko' => null]" />

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card" data-assistant data-url="{{ route('student.assistant.message') }}" data-material="{{ $material?->slug }}">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="h6 mb-0">{{ $material ? 'Tentang: '.$material->title : 'Pertanyaan umum' }}</h2>
                @if ($material)<a href="{{ route('learning.show', $material) }}" class="small">Buka materi</a>@endif
            </div>
            <div class="card-body">
                <div class="inko-log inko-log-page mb-3" data-assistant-log tabindex="0" role="log" aria-live="polite" aria-label="Percakapan dengan Inko">
                    @foreach ($messages as $m)
                        <div class="inko-msg {{ $m->role === 'user' ? 'me' : 'bot' }}"><span class="visually-hidden">{{ $m->role === 'user' ? 'Kamu' : 'Inko' }}:</span>{{ $m->content }}</div>
                    @endforeach
                </div>
                <div class="d-flex flex-wrap gap-1 mb-2">
                    @foreach (['Jelaskan lebih sederhana', 'Beri contoh', 'Aku butuh petunjuk', 'Apa yang sebaiknya kupelajari berikutnya?'] as $chip)
                        <button type="button" class="btn btn-sm btn-light" data-assistant-chip>{{ $chip }}</button>
                    @endforeach
                </div>
                <form data-assistant-form data-ajax class="d-flex gap-2 align-items-end">
                    <div class="flex-grow-1">
                        <label for="inko-page-input" class="visually-hidden">Pertanyaan untuk Inko</label>
                        <textarea id="inko-page-input" class="form-control" rows="2" maxlength="1000" placeholder="Tulis pertanyaanmu…" required></textarea>
                    </div>
                    <x-dictate-button target="#inko-page-input" />
                    <button type="submit" class="btn btn-primary" data-no-spinner="1"><i class="bi bi-send me-1" aria-hidden="true"></i>Kirim</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-body small">
                <h2 class="h6">Yang bisa Inko bantu</h2>
                <ul class="mb-2 ps-3">
                    <li>Menjelaskan ulang dengan bahasa sederhana</li>
                    <li>Memberi contoh dari materi</li>
                    <li>Memberi petunjuk saat kamu kesulitan</li>
                    <li>Menjelaskan maksud soal</li>
                    <li>Menyarankan latihan berikutnya</li>
                </ul>
                <p class="text-muted mb-0">Inko tidak memberi diagnosis dan tidak memberi kunci jawaban. Mode: {{ $driver === 'local' ? 'asisten lokal (berdasarkan isi materi)' : 'layanan AI terhubung' }}.</p>
            </div>
        </div>
        @if ($recent->isNotEmpty())
            <div class="card">
                <div class="card-header"><h2 class="h6 mb-0">Percakapan terakhir</h2></div>
                <ul class="list-group list-group-flush small">
                    @foreach ($recent as $c)
                        <li class="list-group-item"><a href="{{ route('student.assistant', array_filter(['material' => $c->material?->slug])) }}">{{ $c->title ?? 'Tanya Inko' }}</a><span class="text-muted d-block">{{ $c->updated_at->diffForHumans() }}</span></li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
</div>
@endsection
