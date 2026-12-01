@extends('layouts.guest')

@section('title', 'Atur Ulang Kata Sandi')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-5">
            <div class="card shadow-sm">
                <div class="card-body p-4 p-lg-5">
                    <h1 class="h3 mb-4">Buat kata sandi baru</h1>
                    <x-flash />
                    <form method="POST" action="{{ route('password.store') }}">
                        @csrf
                        <input type="hidden" name="token" value="{{ $token }}">
                        <x-form.input name="email" type="email" label="Email" :value="$email" required autocomplete="email" />
                        <x-form.input name="password" type="password" label="Kata sandi baru" required autocomplete="new-password" help="Minimal 8 karakter, berisi huruf dan angka." />
                        <x-form.input name="password_confirmation" type="password" label="Ulangi kata sandi baru" required autocomplete="new-password" />
                        <button type="submit" class="btn btn-primary w-100">Simpan kata sandi</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
