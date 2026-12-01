<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="{{ $a11yClasses }}" style="--a11y-scale: {{ $a11y['font_scale'] / 100 }}">
<head>
    @include('layouts.partials.head')
</head>
<body class="d-flex flex-column">
    <a href="#main-content" class="skip-link">Lewati ke konten utama</a>

    <header class="ik-nav-wrap">
        <div class="container">
            <nav class="navbar navbar-expand-lg navbar-inklusia" aria-label="Navigasi utama">
                <a class="navbar-brand d-flex align-items-center gap-2 me-lg-4" href="{{ route('home') }}">
                    <span class="brand-mark" aria-hidden="true">IN</span>
                    <span>
                        <span class="brand-name">INKLUSIA</span>
                        <span class="brand-tag">Belajar • Bertumbuh • Bersama</span>
                    </span>
                </a>
                <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#publicNav"
                        aria-controls="publicNav" aria-expanded="false" aria-label="Buka menu navigasi">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="publicNav">
                    <ul class="navbar-nav mx-auto gap-lg-1">
                        @foreach ([
                            ['home', 'Beranda', 'home'],
                            ['accessibility', 'Aksesibilitas', 'accessibility'],
                            ['privacy', 'Privasi', 'privacy'],
                        ] as [$route, $label, $pattern])
                            <li class="nav-item">
                                <a class="nav-link @if(request()->routeIs($pattern)) active @endif" href="{{ route($route) }}" @if(request()->routeIs($pattern)) aria-current="page" @endif>{{ $label }}</a>
                            </li>
                        @endforeach
                    </ul>
                    <div class="d-flex gap-2 mt-3 mt-lg-0">
                        @auth
                            <a href="{{ route('dashboard') }}" class="btn btn-sun"><i class="bi bi-speedometer2 me-1" aria-hidden="true"></i> Dashboard</a>
                        @else
                            <a href="{{ route('login') }}" class="btn btn-sun">Masuk</a>
                            <a href="{{ route('register') }}" class="btn btn-leaf"><i class="bi bi-stars me-1" aria-hidden="true"></i>Daftar</a>
                        @endauth
                    </div>
                </div>
            </nav>
        </div>
    </header>

    <main id="main-content" class="flex-grow-1" tabindex="-1">
        @if (session('success') || session('status') || session('error'))
            <div class="container pt-2"><x-flash /></div>
        @endif
        @yield('content')
    </main>

    @include('layouts.partials.footer')
    <x-a11y-toolbar :settings="$a11y" />
    @stack('scripts')
</body>
</html>
