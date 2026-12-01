@extends('layouts.app')

@section('title', 'Latihan selesai dijawab')

@section('content')
<div class="card mx-auto text-center" style="max-width: 640px">
    <div class="card-body p-5">
        <x-illus name="mascot" style="width:140px;height:auto" />
        <h1 class="h3 mt-3">Semua soal sudah kamu jawab!</h1>
        <p class="text-muted">Tekan tombol di bawah untuk melihat hasil dan penjelasannya.</p>
        <form method="POST" action="{{ route('student.attempts.finish', $attempt) }}">
            @csrf
            <button class="btn btn-sun btn-lg"><i class="bi bi-flag me-1" aria-hidden="true"></i>Lihat hasilku</button>
        </form>
    </div>
</div>
@endsection
