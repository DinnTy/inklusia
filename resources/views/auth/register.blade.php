@extends('layouts.guest')

@section('title', 'Daftar')

@section('content')

<style>
    /* Panel ilustrasi sebelah kiri */
    .ik-auth .ik-auth-art {
        display: flex;
        flex-direction: column;
        justify-content: flex-start;
        align-items: stretch;
        padding: 65px 30px 30px;
        height: 100%;
        min-height: 100%;
        box-sizing: border-box;
    }

    .ik-register-tag {
        align-self: flex-start;
        margin-bottom: 18px;
    }

    .ik-register-heading {
        margin-top: 8px;
        margin-bottom: 16px;
        line-height: 1.35;
    }

    .ik-register-features {
        margin-bottom: 18px;
        line-height: 1.8;
    }

    .ik-register-family {
        display: block;
        width: 100%;
        max-height: 190px;
        height: auto;
        object-fit: contain;
        object-position: center;
        margin: 12px auto 0;
    }

    /* Kartu pilihan role */
    .ik-role-card {
        display: flex;
        flex-direction: column;
        height: 100%;
        min-height: 220px;
        padding: 14px !important;
        border-radius: 18px !important;
        overflow: hidden;
    }

    .ik-role-image {
        display: block;
        width: 100%;
        height: 100px;
        object-fit: contain;
        object-position: center;
        border-radius: 12px;
        margin: 0 auto 12px;
    }

    .ik-role-title {
        display: block;
        margin-bottom: 5px;
    }

    .ik-role-description {
        display: block;
        line-height: 1.5;
    }

    @media (max-width: 991.98px) {
        .ik-auth .ik-auth-card {
            margin-top: 15px;
        }
    }

    @media (max-width: 575.98px) {
        .ik-role-card {
            min-height: 200px;
            padding: 10px !important;
        }

        .ik-role-image {
            height: 85px;
        }
    }
</style>

<div class="container ik-auth">
    <div class="row justify-content-center w-100 mx-0">
        <div class="col-xl-11">
            <div class="card ik-auth-card">
                <div class="row g-0">

                    {{-- PANEL ILUSTRASI KIRI --}}
                    <div class="col-lg-5 d-none d-lg-block">
                        <div class="ik-auth-art">

                            <span class="tape ik-register-tag">
                                Gratis untuk semua
                            </span>

                            <h2 class="h4 ik-register-heading">
                                Bergabung dengan ekosistem pendidikan inklusif.
                            </h2>

                            <ul class="list-unstyled small fw-bold ik-register-features">
                                <li>
                                    <i class="bi bi-check-circle-fill text-success me-1" aria-hidden="true"></i>
                                    Rekomendasi belajar adaptif
                                </li>
                                <li>
                                    <i class="bi bi-check-circle-fill text-success me-1" aria-hidden="true"></i>
                                    Materi multi-format
                                </li>
                                <li>
                                    <i class="bi bi-check-circle-fill text-success me-1" aria-hidden="true"></i>
                                    Konsultasi dengan guru
                                </li>
                            </ul>

                            <img
                                src="{{ asset('assets/inklusia/img/keluarga.webp') }}"
                                alt="Ilustrasi keluarga yang mendukung pendidikan inklusif"
                                class="ik-register-family"
                            >

                        </div>
                    </div>

                    {{-- FORM REGISTRASI --}}
                    <div class="col-lg-7">
                        <div class="card-body p-4 p-lg-5">

                            <h1 class="h2 ik-page-title mb-1">
                                Buat akun INKLUSIA
                            </h1>

                            <p class="text-muted mb-4">
                                Akun siswa dibuat oleh orang tua dari halaman EduProfile setelah mendaftar.
                            </p>

                            <x-flash />

                            <form method="POST" action="{{ route('register') }}" novalidate>
                                @csrf

                                {{-- PILIH ROLE --}}
                                <fieldset class="mb-3">

                                    <legend class="form-label fw-semibold fs-6">
                                        Saya mendaftar sebagai
                                        <span class="text-danger" aria-hidden="true">*</span>
                                    </legend>

                                    <div class="row g-3">

                                        @foreach ([
                                            'parent' => [
                                                'Orang tua / wali',
                                                'Kelola profil belajar anak, pantau perkembangan, konsultasi dengan guru.',
                                                'keluarga.webp'
                                            ],
                                            'teacher' => [
                                                'Guru',
                                                'Buat materi dan aktivitas pembelajaran. Akun aktif setelah diverifikasi admin.',
                                                'guru.webp'
                                            ]
                                        ] as $value => [$label, $desc, $image])

                                            <div class="col-sm-6">

                                                <input
                                                    type="radio"
                                                    class="btn-check"
                                                    name="role"
                                                    id="role-{{ $value }}"
                                                    value="{{ $value }}"
                                                    @checked(old('role', 'parent') === $value)
                                                    required
                                                >

                                                <label
                                                    class="btn btn-outline-primary w-100 text-start ik-role-card"
                                                    for="role-{{ $value }}"
                                                >

                                                    <img
                                                        src="{{ asset('assets/inklusia/img/' . $image) }}"
                                                        alt="Ilustrasi {{ $label }}"
                                                        class="ik-role-image"
                                                    >

                                                    <span class="fw-bold ik-role-title">
                                                        {{ $label }}
                                                    </span>

                                                    <span class="small fw-normal ik-role-description">
                                                        {{ $desc }}
                                                    </span>

                                                </label>

                                            </div>

                                        @endforeach

                                    </div>

                                    @error('role')
                                        <div class="text-danger small mt-1">
                                            {{ $message }}
                                        </div>
                                    @enderror

                                </fieldset>

                                {{-- DATA PENGGUNA --}}
                                <x-form.input
                                    name="name"
                                    label="Nama lengkap"
                                    required
                                    autocomplete="name"
                                />

                                <div class="row">
                                    <div class="col-md-6">
                                        <x-form.input
                                            name="email"
                                            type="email"
                                            label="Email"
                                            required
                                            autocomplete="email"
                                        />
                                    </div>

                                    <div class="col-md-6">
                                        <x-form.input
                                            name="phone"
                                            type="tel"
                                            label="Nomor telepon"
                                            autocomplete="tel"
                                            help="Opsional."
                                        />
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <x-form.input
                                            name="password"
                                            type="password"
                                            label="Kata sandi"
                                            required
                                            autocomplete="new-password"
                                            help="Minimal 8 karakter, berisi huruf dan angka."
                                        />
                                    </div>

                                    <div class="col-md-6">
                                        <x-form.input
                                            name="password_confirmation"
                                            type="password"
                                            label="Ulangi kata sandi"
                                            required
                                            autocomplete="new-password"
                                        />
                                    </div>
                                </div>

                                {{-- PERSETUJUAN --}}
                                <div class="form-check mb-4">

                                    <input
                                        class="form-check-input @error('terms') is-invalid @enderror"
                                        type="checkbox"
                                        name="terms"
                                        id="terms"
                                        value="1"
                                        @checked(old('terms'))
                                        required
                                    >

                                    <label class="form-check-label" for="terms">
                                        Saya telah membaca
                                        <a
                                            href="{{ route('privacy') }}"
                                            target="_blank"
                                            rel="noopener"
                                        >
                                            kebijakan privasi & penggunaan data
                                        </a>.
                                    </label>

                                    @error('terms')
                                        <div class="invalid-feedback">
                                            {{ $message }}
                                        </div>
                                    @enderror

                                </div>

                                {{-- TOMBOL DAFTAR --}}
                                <button
                                    type="submit"
                                    class="btn btn-leaf btn-lg w-100"
                                >
                                    <i class="bi bi-stars me-1" aria-hidden="true"></i>
                                    Daftar
                                </button>

                            </form>

                            <p class="text-center mt-4 mb-0">
                                Sudah punya akun?
                                <a href="{{ route('login') }}" class="fw-bold">
                                    Masuk
                                </a>
                            </p>

                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>

@endsection
