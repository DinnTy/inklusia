@extends('layouts.guest')

@section('title', 'Education Without Barriers')

@section('content')
    @php
        $hero = $contents['hero'] ?? null;
        $about = $contents['about'] ?? null;
        $principle = $contents['principle'] ?? null;
        $cta = $contents['cta'] ?? null;

        $heroWords = preg_split('/\s+/', trim($hero?->title ?? 'Belajar tanpa batas untuk setiap anak'));
        $heroHighlight = implode(' ', array_slice($heroWords, -2));
        $heroLead = implode(' ', array_slice($heroWords, 0, max(count($heroWords) - 2, 0)));

        $go = fn ($r) => auth()->check() ? route($r) : route('register');

        $features = [
            [
                'title' => 'Adaptive Learning',
                'description' => 'Rekomendasi materi sesuai preferensi & perkembangan, lengkap dengan alasannya.',
                'url' => $go('dashboard'),
                'tone' => 'mint',
                'image' => 'anak-sd.webp',
                'alt' => 'Siswa sedang belajar',
                'type' => 'image',
                'icon' => null,
            ],
            [
                'title' => 'Multi-format',
                'description' => 'Teks, versi sederhana, langkah bertahap, gambar, audio & video.',
                'url' => $go('learning.index'),
                'tone' => 'sky',
                'image' => 'guru.webp',
                'alt' => 'Guru menyampaikan materi pembelajaran',
                'type' => 'image',
                'icon' => null,
            ],
            [
                'title' => 'Interactive Learning',
                'description' => 'Kuis, flashcard, mencocokkan & mengurutkan — dengan petunjuk.',
                'url' => $go('dashboard'),
                'tone' => 'sun',
                'image' => 'anak-sd.webp',
                'alt' => 'Anak mengikuti kegiatan belajar',
                'type' => 'image',
                'icon' => null,
            ],
            [
                'title' => 'Tanya Inko',
                'description' => 'Asisten belajar yang menjelaskan ulang dan memberi petunjuk.',
                'url' => $go('dashboard'),
                'tone' => 'lilac',
                'image' => null,
                'alt' => 'Maskot Inko',
                'type' => 'mascot',
                'icon' => null,
            ],
            [
                'title' => 'Teacher & Parent Connect',
                'description' => 'Laporan perkembangan, target, dan konsultasi orang tua–guru.',
                'url' => $go('dashboard'),
                'tone' => 'peach',
                'image' => 'keluarga.webp',
                'alt' => 'Keluarga mendukung pendidikan anak',
                'type' => 'image',
                'icon' => null,
            ],
            [
                'title' => 'Accessibility',
                'description' => 'Baca suara, dikte, mode disleksia, kontras & penggaris baca.',
                'url' => route('accessibility'),
                'tone' => 'pink',
                'image' => null,
                'alt' => 'Fitur aksesibilitas',
                'type' => 'icon',
                'icon' => 'bi-universal-access',
            ],
        ];

        $roles = [
            [
                'image' => 'keluarga.webp',
                'name' => 'Orang tua',
                'description' => 'Kelola EduProfile anak, atur izin data, pantau perkembangan, dan konsultasi dengan guru.',
                'tone' => 'peach',
                'alt' => 'Orang tua mendukung pendidikan anak',
            ],
            [
                'image' => 'anak-sd.webp',
                'name' => 'Siswa',
                'description' => 'Dapat rekomendasi sesuai gaya belajar, berlatih interaktif, dan tanya Inko saat kesulitan.',
                'tone' => 'sun',
                'alt' => 'Anak sedang belajar',
            ],
            [
                'image' => 'guru.webp',
                'name' => 'Guru',
                'description' => 'Buat materi & latihan, tetapkan kompetensi, pantau penguasaan, dan beri saran belajar.',
                'tone' => 'lilac',
                'alt' => 'Guru mendampingi siswa',
            ],
            [
                'image' => 'admin.webp',
                'name' => 'Admin sekolah',
                'description' => 'Kelola pengguna, penugasan guru–siswa, kompetensi, dan pantau statistik platform.',
                'tone' => 'mint',
                'alt' => 'Admin sekolah mengelola platform',
            ],
        ];
    @endphp

    {{-- HERO --}}
    <section class="ik-hero" aria-labelledby="hero-title">
        <span class="ik-sun ik-float-slow" aria-hidden="true"></span>

        <div class="container position-relative">
            <div class="row align-items-center g-4">
                <div class="col-lg-6" data-reveal>
                    <span class="tape mb-3">Platform pendidikan inklusif</span>

                    <h1 id="hero-title" class="ik-hero-title mt-3 mb-3">
                        {{ $heroLead }}
                        <span class="hl">{{ $heroHighlight }}</span>
                    </h1>

                    <p class="ik-hero-lead mb-4">
                        {{ $hero?->body ?? 'Every learner is different. Every learning journey matters. INKLUSIA menyesuaikan cara belajar dengan setiap siswa.' }}
                    </p>

                    <div class="d-flex flex-wrap gap-3 align-items-center">
                        @guest
                            <a href="{{ route('register') }}" class="btn btn-sun btn-lg">
                                <i class="bi bi-rocket-takeoff me-1" aria-hidden="true"></i>
                                Mulai sekarang
                            </a>
                        @else
                            <a href="{{ route('dashboard') }}" class="btn btn-sun btn-lg">
                                <i class="bi bi-speedometer2 me-1" aria-hidden="true"></i>
                                Buka dashboard
                            </a>
                        @endguest

                        <a href="#fitur" class="btn btn-outline-primary btn-lg">
                            <i class="bi bi-stars me-1" aria-hidden="true"></i>
                            Lihat fitur
                        </a>
                    </div>

                    <p class="small fw-bold mt-3 mb-0 text-muted">
                        <i class="bi bi-quote" aria-hidden="true"></i>
                        Education Without Barriers.
                    </p>
                </div>

                <div class="col-lg-6" data-reveal>
                    <div class="ik-hero-art ik-hero-family">
                        <img
                            src="{{ asset('assets/inklusia/img/keluarga.webp') }}"
                            alt="Ilustrasi keluarga mendukung pendidikan inklusif anak"
                            class="ik-hero-family-image"
                            fetchpriority="high"
                        >
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- TRUST --}}
    <div class="container">
        <div class="ik-trust" role="list" aria-label="Komitmen INKLUSIA">
            <span role="listitem">
                <i class="bi bi-shield-check text-success" aria-hidden="true"></i>
                Tanpa diagnosis & label
            </span>
            <span role="listitem">
                <i class="bi bi-lock" style="color:#2f5bd3" aria-hidden="true"></i>
                Data anak terlindungi
            </span>
            <span role="listitem">
                <i class="bi bi-universal-access" style="color:#ff5f7e" aria-hidden="true"></i>
                Ramah aksesibilitas
            </span>
            <span role="listitem">
                <i class="bi bi-heart-fill" style="color:#ff7a59" aria-hidden="true"></i>
                Gratis & tanpa iklan
            </span>
        </div>
    </div>

    {{-- FITUR --}}
    <section id="fitur" class="container py-5 mt-2" aria-labelledby="features-title">
        <x-section-title
            id="features-title"
            title="Jelajahi Fitur"
            subtitle="Setiap siswa berbeda — pengalaman belajarnya pun dapat disesuaikan."
            data-reveal
        />

        <div class="row g-4">
            @foreach ($features as $i => $feature)
                <div
                    class="col-12 col-sm-6 col-lg-4"
                    data-reveal
                    style="transition-delay: {{ $i * 60 }}ms"
                >
                    <a
                        href="{{ $feature['url'] }}"
                        class="ik-feature-card tone-{{ $feature['tone'] }}"
                    >
                        <div class="ik-feature-art">
                            @if ($feature['type'] === 'mascot')
                                <div class="ik-feature-mascot">
                                    <x-illus name="mascot" />
                                </div>
                            @elseif ($feature['type'] === 'icon')
                                <div class="ik-feature-icon" aria-hidden="true">
                                    <i class="bi {{ $feature['icon'] }}"></i>
                                </div>
                            @else
                                <img
                                    src="{{ asset('assets/inklusia/img/' . $feature['image']) }}"
                                    alt="{{ $feature['alt'] }}"
                                    class="ik-feature-image"
                                    loading="lazy"
                                >
                            @endif
                        </div>

                        <div class="ik-feature-content">
                            <h3 class="ik-feature-title">
                                {{ $feature['title'] }}
                            </h3>

                            <p class="ik-feature-description">
                                {{ $feature['description'] }}
                            </p>

                            <span class="ik-feature-link">
                                Pelajari fitur
                                <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
                            </span>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>
    </section>

    {{-- MENGAPA --}}
    <x-wave fill="#ffffff" />

    <section class="ik-band ik-band-white py-5" aria-labelledby="about-title">
        <div class="container">
            <div class="row g-5 align-items-center">
                <div class="col-lg-6" data-reveal>
                    <span class="tape tape-blue">Mengapa INKLUSIA?</span>

                    <h2 id="about-title" class="ik-section-title mt-3">
                        {{ $about?->title ?? 'Mengapa INKLUSIA?' }}
                    </h2>

                    <p class="fs-5 text-muted">
                        {{ $about?->body }}
                    </p>

                    <div class="card border-0 mt-4" style="background:var(--tone-mint)">
                        <div class="card-body d-flex gap-3">
                            <span
                                class="stat-icon flex-shrink-0 bg-white"
                                style="width:52px;height:52px;border-radius:16px;display:flex;align-items:center;justify-content:center;font-size:1.5rem;color:#127a51"
                                aria-hidden="true"
                            >
                                <i class="bi bi-shield-heart"></i>
                            </span>

                            <div>
                                <h3 class="h5 mb-1">
                                    {{ $principle?->title ?? 'Berbasis preferensi, bukan label' }}
                                </h3>
                                <p class="mb-0">{{ $principle?->body }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-6" data-reveal>
                    <div class="position-relative text-center">
                        <x-illus
                            name="school"
                            class="w-100 h-auto"
                            style="max-width:460px"
                        />

                        <x-mascot-tip
                            class="mt-3 text-start justify-content-center"
                            :tips="[
                                'Halo! Aku Inko. Klik aku untuk tips seputar INKLUSIA.',
                                'Setiap rekomendasi materi punya alasan yang bisa kamu baca.',
                                'Siswa boleh memilih format belajar favorit: teks, gambar, audio, video, atau interaktif.',
                                'Guru hanya melihat preferensi belajar anak bila orang tua mengizinkan.',
                                'Tekan tombol ♿ di kanan bawah untuk memperbesar teks atau menyalakan kontras tinggi.',
                            ]"
                        />
                    </div>
                </div>
            </div>
        </div>
    </section>

    <x-wave fill="#ffffff" flip />

    {{-- STATISTIK --}}
    <section class="container py-5" aria-labelledby="stats-title">
        <x-section-title
            id="stats-title"
            title="INKLUSIA dalam Angka"
            subtitle="Diambil langsung dari database platform."
            data-reveal
        />

        <div class="row g-3">
            <div class="col-6 col-lg-3" data-reveal>
                <x-stat-card icon="bi-person-hearts" label="Siswa belajar" :value="$stats['students']" tone="mint" />
            </div>
            <div class="col-6 col-lg-3" data-reveal>
                <x-stat-card icon="bi-patch-question" label="Latihan interaktif" :value="$stats['quizzes']" tone="sky" />
            </div>
            <div class="col-6 col-lg-3" data-reveal>
                <x-stat-card icon="bi-journal-richtext" label="Materi terbit" :value="$stats['materials']" tone="sun" />
            </div>
            <div class="col-6 col-lg-3" data-reveal>
                <x-stat-card icon="bi-person-workspace" label="Guru aktif" :value="$stats['teachers']" tone="pink" />
            </div>
        </div>
    </section>

    {{-- MATERI & KEBUTUHAN --}}
    <x-wave fill="#e8faf1" />

    <section class="ik-band ik-band-mint py-5" aria-labelledby="materials-title">
        <div class="container">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3" data-reveal>
                <div>
                    <h2 id="materials-title" class="ik-section-title mb-1">
                        Materi Pilihan
                    </h2>
                    <p class="text-muted mb-0">
                        Materi publik dalam berbagai format — pilih yang paling nyaman.
                    </p>
                </div>

                <a
                    href="{{ auth()->check() ? route('learning.index') : route('login') }}"
                    class="btn btn-outline-primary"
                >
                    Lihat semua materi
                    <i class="bi bi-arrow-right" aria-hidden="true"></i>
                </a>
            </div>

            @if ($needs->isNotEmpty())
                <div
                    class="d-flex flex-wrap gap-2 mb-4"
                    aria-label="Kelompok kebutuhan belajar"
                    data-reveal
                >
                    @foreach ($needs as $need)
                        <a
                            href="{{ auth()->check() ? route('learning.index', ['need' => $need->id]) : route('login') }}"
                            class="ik-chip"
                        >
                            <i class="bi {{ $need->icon ?? 'bi-stars' }}" aria-hidden="true"></i>
                            {{ $need->name }}
                            <span class="count">{{ $need->materials_count }}</span>
                        </a>
                    @endforeach
                </div>
            @endif

            @if ($materials->isEmpty())
                <x-empty-state
                    illus="reader"
                    title="Materi publik segera hadir"
                    message="Guru dan admin sedang menyiapkan materi pembelajaran."
                />
            @else
                <x-carousel label="Materi pilihan">
                    @foreach ($materials as $material)
                        <div>
                            <x-material-card :material="$material" />
                        </div>
                    @endforeach
                </x-carousel>

                @guest
                    <p class="small text-muted mt-1 mb-0">
                        <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                        Masuk atau daftar gratis untuk membuka materi.
                    </p>
                @endguest
            @endif
        </div>
    </section>

    <x-wave fill="#e8faf1" flip />

    {{-- UNTUK SIAPA --}}
    <x-wave fill="#e4f1ff" />

    <section class="ik-band ik-band-sky py-5" aria-labelledby="roles-title">
        <div class="container">
            <x-section-title
                id="roles-title"
                title="Untuk Semua yang Peduli"
                subtitle="Setiap peran punya dashboard dan hak akses sendiri."
                data-reveal
            />

            <div class="row g-4">
                @foreach ($roles as $role)
                    <div class="col-md-6 col-lg-3" data-reveal>
                        <article class="card ik-role-card h-100 tone-{{ $role['tone'] }}">
                            <div class="ik-role-image-wrapper">
                                <img
                                    src="{{ asset('assets/inklusia/img/' . $role['image']) }}"
                                    alt="{{ $role['alt'] }}"
                                    class="ik-role-image"
                                    loading="lazy"
                                >
                            </div>

                            <div class="card-body">
                                <h3 class="h5">{{ $role['name'] }}</h3>
                                <p class="text-muted mb-0">
                                    {{ $role['description'] }}
                                </p>
                            </div>
                        </article>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <x-wave fill="#e4f1ff" flip />

{{-- AJAKAN --}}
<section class="container py-5" aria-labelledby="cta-title">
    <div class="ik-hello tone-sky mb-0" data-reveal>
        <span class="ik-hello-cloud c1" aria-hidden="true"></span>
        <span class="ik-hello-cloud c2" aria-hidden="true"></span>

        <div class="ik-hello-text">
            <span class="tape">Gratis untuk semua</span>

            <h2 id="cta-title" class="ik-hello-title">
                {{ $cta?->title ?? 'Mulai perjalanan belajar tanpa batas' }}
            </h2>

            <p class="ik-hello-sub">
                Daftar sebagai orang tua untuk membuat profil belajar anak,
                memantau perkembangannya, dan terhubung dengan guru.
            </p>

            <div class="d-flex flex-wrap gap-2 mt-3">
                @guest
                    <a href="{{ route('register') }}" class="btn btn-sun btn-lg">
                        Daftar sekarang
                    </a>
                @else
                    <a href="{{ route('dashboard') }}" class="btn btn-sun btn-lg">
                        Ke Dashboard
                    </a>
                @endguest
            </div>
        </div>

        <div class="ik-hello-art">
           <img
    src="{{ asset('assets/inklusia/img/keluarga.webp') }}"
    alt="Keluarga mendukung pendidikan inklusif anak"
    class="ik-float-slow"
    style="width:100%; max-width:380px; height:auto; object-fit:contain;"
>
        </div>
    </div>
</section>
@endsection
