@extends('layouts.guest')

@section('title', 'Masuk')

@section('content')
<div class="container ik-auth">
    <div class="row justify-content-center w-100 mx-0">
        <div class="col-lg-10 col-xl-9">
            <div class="card ik-auth-card">
                <div class="row g-0">
                    <div class="col-md-5 d-none d-md-block">
                        <div class="ik-auth-art">
                            <x-illus name="cloud" class="ik-cloud ik-drift" style="position:absolute;top:24px;left:20px" />
                            <x-illus name="cloud" class="ik-cloud ik-drift" style="position:absolute;top:90px;right:10px;width:90px" />

                            <span class="tape mb-2 align-self-start">Selamat datang kembali!</span>
                            <h2 class="h4 mb-3">Ayo lanjutkan belajar bersama.</h2>

                            <img
                                src="{{ asset('assets/inklusia/img/keluarga.webp') }}"
                                alt="Ilustrasi keluarga yang mendukung pendidikan inklusif"
                                class="img-fluid rounded-4"
                                style="width:100%; max-height:320px; object-fit:contain;"
                            >
                        </div>
                    </div>

                    <div class="col-md-7">
                        <div class="card-body p-4 p-lg-5">
                            <h1 class="h2 ik-page-title mb-1">Masuk ke INKLUSIA</h1>
                            <p class="text-muted mb-4">Gunakan email dan kata sandi akun Anda.</p>

                            @if ($errors->any())
                                <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
                            @endif

                            <form method="POST" action="{{ route('login') }}" novalidate>
                                @csrf
                                <x-form.input name="email" type="email" label="Email" required autocomplete="email" autofocus />
                                <x-form.input name="password" type="password" label="Kata sandi" required autocomplete="current-password" />

                                <div class="d-flex justify-content-between align-items-center mb-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="remember" id="remember" value="1">
                                        <label class="form-check-label" for="remember">Ingat saya</label>
                                    </div>
                                    <a href="{{ route('password.request') }}" class="small">Lupa kata sandi?</a>
                                </div>

                                <button type="submit" class="btn btn-sun w-100 btn-lg">Masuk</button>
                            </form>

                            <p class="text-center mt-4 mb-0">
                                Belum punya akun? <a href="{{ route('register') }}" class="fw-bold">Daftar gratis</a>
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            @if (app()->isLocal())
                <div class="alert alert-light border mt-3 small" role="note">
                    <strong>Akun demo (lingkungan lokal):</strong> admin@inklusia.test, guru@inklusia.test, orangtua@inklusia.test, siswa@inklusia.test — kata sandi <code>Password123!</code>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
