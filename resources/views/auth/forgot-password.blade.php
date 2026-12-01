@extends('layouts.guest')

@section('title', 'Lupa Kata Sandi')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-5">
            <div class="card shadow-sm">
                <div class="card-body p-4 p-lg-5">
                    <h1 class="h3">Lupa kata sandi</h1>
                    <p class="text-muted">Masukkan email akun Anda. Kami akan mengirim tautan untuk membuat kata sandi baru.</p>
                    @if (config('mail.default') === 'log')
                        <div class="alert alert-warning small" role="note">
                            Mode pengembangan: email dicatat di <code>storage/logs/laravel.log</code>. Atur konfigurasi SMTP di <code>.env</code> untuk mengirim email sungguhan.
                        </div>
                    @endif
                    <form method="POST" action="{{ route('password.email') }}">
                        @csrf
                        <x-form.input name="email" type="email" label="Email" required autocomplete="email" autofocus />
                        <button type="submit" class="btn btn-primary w-100">Kirim tautan reset</button>
                    </form>
                    <p class="text-center mt-4 mb-0"><a href="{{ route('login') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali ke halaman masuk</a></p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
