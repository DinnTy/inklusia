@extends('layouts.guest')

@section('title', 'Verifikasi Email')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="card shadow-sm">
                <div class="card-body p-4 p-lg-5 text-center">
                    <span class="feature-icon mb-3" aria-hidden="true"><i class="bi bi-envelope-check"></i></span>
                    <h1 class="h3">Verifikasi email Anda</h1>
                    <p class="text-muted">Kami telah mengirim tautan verifikasi ke <strong>{{ auth()->user()->email }}</strong>. Klik tautan tersebut untuk melanjutkan.</p>
                    <div class="d-flex flex-wrap justify-content-center gap-2">
                        <form method="POST" action="{{ route('verification.send') }}">
                            @csrf
                            <button type="submit" class="btn btn-primary">Kirim ulang tautan</button>
                        </form>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="btn btn-outline-secondary">Keluar</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
