<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="{{ $a11yClasses }}" style="--a11y-scale: {{ $a11y['font_scale'] / 100 }}">
<head>
    @include('layouts.partials.head')
</head>
<body>
    <a href="#main-content" class="skip-link">Lewati ke konten utama</a>

    <div class="app-shell">
        @include('layouts.partials.sidebar')

        <div class="app-main">
            <header class="app-topbar sticky-top">
                <div class="topbar-inner d-flex align-items-center gap-2 px-2 py-2">
                    <button class="btn btn-light d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#appSidebar"
                            aria-controls="appSidebar" aria-label="Buka menu samping">
                        <i class="bi bi-list fs-5" aria-hidden="true"></i>
                    </button>
                    <span class="d-none d-md-inline-flex align-items-center gap-2 ps-2 fw-bold">
                        <span><span data-greeting>Halo</span>, {{ \Illuminate\Support\Str::before(auth()->user()->name, ' ') }}!</span>
                        <span class="badge badge-soft">{{ auth()->user()->role->name }}</span>
                    </span>

                    <div class="ms-auto d-flex align-items-center gap-2">
                        <a href="{{ route('learning.index') }}" class="btn btn-light d-none d-sm-inline-flex" aria-label="Materi pembelajaran">
                            <i class="bi bi-collection-play" aria-hidden="true"></i>
                        </a>
                        <a href="{{ route('notifications.index') }}" class="btn btn-light position-relative" aria-label="Notifikasi">
                            <i class="bi bi-bell" aria-hidden="true"></i>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"
                                  data-notification-badge data-poll-url="{{ url('/api/notifications') }}"
                                  @if (! $unreadNotifications) hidden @endif>{{ $unreadNotifications > 99 ? '99+' : $unreadNotifications }}</span>
                            <span class="visually-hidden" data-notification-sr aria-live="polite">{{ $unreadNotifications }} notifikasi belum dibaca</span>
                        </a>

                        <div class="dropdown">
                            <button class="btn btn-light d-flex align-items-center gap-2 ps-1" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <span class="avatar" aria-hidden="true">{{ auth()->user()->initials() }}</span>
                                <span class="d-none d-sm-inline text-truncate" style="max-width: 160px">{{ auth()->user()->name }}</span>
                                <i class="bi bi-chevron-down small" aria-hidden="true"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="bi bi-person me-2" aria-hidden="true"></i>Profil & aksesibilitas</a></li>
                                <li><a class="dropdown-item" href="{{ route('home') }}"><i class="bi bi-house me-2" aria-hidden="true"></i>Halaman utama</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button type="submit" class="dropdown-item text-danger" data-no-spinner="1"><i class="bi bi-box-arrow-right me-2" aria-hidden="true"></i>Keluar</button>
                                    </form>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </header>

            <main id="main-content" class="app-content px-3 px-lg-4 py-4" tabindex="-1">
                <x-flash />
                @yield('content')
            </main>

            <footer class="app-footer px-4 py-3 small text-center">
                <span class="tape tape-blue me-2">INKLUSIA</span> Education Without Barriers &middot; <a href="{{ route('privacy') }}">Privasi</a> &middot; <a href="{{ route('accessibility') }}">Aksesibilitas</a>
            </footer>
        </div>
    </div>

    <x-a11y-toolbar :settings="$a11y" :save-url="route('profile.accessibility')" />
    @stack('scripts')
</body>
</html>
