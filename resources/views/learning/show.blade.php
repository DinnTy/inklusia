@extends('layouts.app')

@section('title', $material->title)

@section('content')
@php
    $user = auth()->user();
    $steps = $material->stepList();
    $modes = array_filter([
        'full' => ['Lengkap', 'bi-file-text'],
        'simple' => $material->hasSimplified() ? ['Bahasa sederhana', 'bi-chat-square-text'] : null,
        'steps' => $steps ? ['Langkah demi langkah', 'bi-list-ol'] : null,
    ]);

    $signVideos = $material->signLanguageVideos
        ->where('is_active', true)
        ->keyBy('language_type');
@endphp

<x-page-header :title="$material->title" :subtitle="$material->subject.' • '.$material->levelLabel()"
    :breadcrumbs="['Dashboard' => route('dashboard'), 'Materi' => route('learning.index'), $material->title => null]">
    @can('update', $material)
        <a href="{{ $user->isAdmin() ? route('admin.materials.edit', $material) : route('teacher.materials.edit', $material) }}" class="btn btn-outline-primary">
            <i class="bi bi-pencil me-1" aria-hidden="true"></i>Edit materi
        </a>
        @if ($user->isTeacher())
            <a href="{{ route('teacher.activities.create', ['material' => $material->id]) }}" class="btn btn-primary">
                <i class="bi bi-clipboard-plus me-1" aria-hidden="true"></i>Buat aktivitas
            </a>
            <a href="{{ route('quizzes.create', ['material' => $material->id]) }}" class="btn btn-outline-primary">
                <i class="bi bi-patch-question me-1" aria-hidden="true"></i>Buat latihan
            </a>
        @endif
    @endcan
</x-page-header>

<div class="row g-4" @if($student) data-study-tracker data-heartbeat-url="{{ route('learning.heartbeat', $material) }}" @endif>
    <div class="col-lg-8">
        @if ($material->description)
            <p class="lead">{{ $material->description }}</p>
        @endif

        @if (count($modes) > 1)
            <nav class="mb-3" aria-label="Cara membaca materi">
                <span class="small fw-semibold me-2">Cara membaca:</span>
                <div class="btn-group flex-wrap" role="group">
                    @foreach ($modes as $key => [$label, $icon])
                        <a href="{{ route('learning.show', [$material, 'mode' => $key] + array_filter(['format' => request('format')])) }}" class="btn btn-sm btn-outline-primary @if($mode === $key) active @endif" @if($mode === $key) aria-current="true" @endif>
                            <i class="bi {{ $icon }} me-1" aria-hidden="true"></i>{{ $label }}
                        </a>
                    @endforeach
                </div>
            </nav>
        @endif

        @if ($mode === 'simple' && $material->hasSimplified())
            <section class="card mb-4 simple-card" aria-labelledby="simple-title">
                <div class="card-body">
                    <div class="d-flex justify-content-between flex-wrap gap-2 mb-2">
                        <h2 id="simple-title" class="h5 mb-0"><i class="bi bi-chat-square-text me-1" aria-hidden="true"></i>Versi bahasa sederhana</h2>
                        <x-speak-button target="#simple-text" />
                    </div>
                    <div id="simple-text" class="material-text">{{ $material->simplified_content }}</div>
                </div>
            </section>
        @elseif ($mode === 'steps' && $steps)
            <section class="card mb-4" aria-labelledby="steps-title" data-stepper>
                <div class="card-body">
                    <div class="d-flex justify-content-between flex-wrap gap-2 mb-2">
                        <h2 id="steps-title" class="h5 mb-0"><i class="bi bi-list-ol me-1" aria-hidden="true"></i>Langkah demi langkah</h2>
                        <span class="small fw-bold" data-step-counter aria-live="polite"></span>
                    </div>
                    <ol class="step-list">
                        @foreach ($steps as $i => $step)
                            <li class="step-item" data-step id="step-{{ $i }}">
                                @if ($step['title'])<h3 class="h6">{{ $step['title'] }}</h3>@endif
                                <div class="material-text" id="step-text-{{ $i }}">{{ $step['body'] }}</div>
                                <x-speak-button :target="'#step-text-'.$i" label="Dengarkan langkah ini" class="mt-2" />
                            </li>
                        @endforeach
                    </ol>
                    <div class="d-flex justify-content-between mt-3" data-step-nav hidden>
                        <button type="button" class="btn btn-outline-primary" data-step-prev><i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Sebelumnya</button>
                        <button type="button" class="btn btn-primary" data-step-next>Berikutnya<i class="bi bi-arrow-right ms-1" aria-hidden="true"></i></button>
                    </div>
                </div>
            </section>
        @endif

        {{-- FORMAT MATERI --}}
        @if ($formats->isEmpty() && $signVideos->isEmpty())
            <x-empty-state icon="bi-file-earmark-x" title="Materi belum memiliki konten" message="Guru belum menambahkan format materi atau video bahasa isyarat." />
        @elseif ($formats->isNotEmpty())
            <div class="card">
                <div class="card-header pb-0 border-0">
                    <p class="small text-muted mb-2" id="format-help">Pilih format belajar:</p>
                    <ul class="nav nav-tabs card-header-tabs" role="tablist" aria-describedby="format-help">
                        @foreach ($formats as $f)
                            <li class="nav-item" role="presentation">
                                <button class="nav-link @if($active && $active->id === $f->id) active @endif" id="tab-{{ $f->id }}"
                                        data-bs-toggle="tab" data-bs-target="#pane-{{ $f->id }}" type="button" role="tab"
                                        aria-controls="pane-{{ $f->id }}" aria-selected="{{ $active && $active->id === $f->id ? 'true' : 'false' }}">
                                    <i class="bi {{ $f->format->icon }} me-1" aria-hidden="true"></i>{{ $f->format->name }}
                                </button>
                            </li>
                        @endforeach
                    </ul>
                </div>
                <div class="card-body tab-content">
                    @foreach ($formats as $f)
                        @php $fileUrl = $f->hasFile() ? route('learning.file', [$material, $f]) : null; @endphp
                        <div class="tab-pane fade @if($active && $active->id === $f->id) show active @endif" id="pane-{{ $f->id }}" role="tabpanel" aria-labelledby="tab-{{ $f->id }}" tabindex="0">
                            @switch($f->format->code)
                                @case('text')
                                    <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
                                        <x-speak-button :target="'#material-text-'.$f->id" label="Dengarkan teks" />
                                        <span class="small text-muted">Kecepatan suara diatur di panel Aksesibilitas.</span>
                                    </div>
                                    <div id="material-text-{{ $f->id }}" class="material-text">{{ $material->content }}</div>
                                    @break

                                @case('pdf')
                                    <p class="mb-2"><i class="bi bi-file-earmark-pdf me-1" aria-hidden="true"></i>{{ $f->original_name }} <span class="text-muted small">({{ $f->humanSize() }})</span></p>
                                    <div class="ratio ratio-4x3 border rounded mb-3">
                                        <iframe src="{{ $fileUrl }}" title="Dokumen PDF: {{ $material->title }}" loading="lazy"></iframe>
                                    </div>
                                    <div class="d-flex gap-2">
                                        <a href="{{ $fileUrl }}" target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm">Buka di tab baru</a>
                                        <a href="{{ route('learning.file', [$material, $f, 'download' => 1]) }}" class="btn btn-primary btn-sm"><i class="bi bi-download me-1" aria-hidden="true"></i>Unduh PDF</a>
                                    </div>
                                    @break

                                @case('image')
                                    <figure class="mb-0">
                                        <img src="{{ $fileUrl }}" alt="{{ $f->alt_text ?: 'Gambar materi '.$material->title }}" class="img-fluid rounded border" loading="lazy">
                                        @if ($f->alt_text)
                                            <figcaption class="small text-muted mt-2"><strong>Deskripsi gambar:</strong> {{ $f->alt_text }}</figcaption>
                                        @endif
                                    </figure>
                                    @break

                                @case('audio')
                                    <audio controls preload="metadata" class="w-100 mb-3">
                                        <source src="{{ $fileUrl }}" type="{{ $f->mime_type }}">
                                        Browser Anda tidak mendukung pemutar audio. <a href="{{ $fileUrl }}">Unduh audio</a>.
                                    </audio>
                                    @if ($f->transcript)
                                        <details open><summary class="fw-semibold">Transkrip audio</summary><p class="text-pre mt-2">{{ $f->transcript }}</p></details>
                                    @endif
                                    @break

                                @case('video')
                                    @if ($f->hasFile())
                                        <video controls preload="metadata" class="w-100 rounded border mb-3">
                                            <source src="{{ $fileUrl }}" type="{{ $f->mime_type }}">
                                            @if ($f->caption_path)
                                                <track kind="captions" srclang="id" label="Indonesia" src="{{ route('learning.file', [$material, $f, 'caption' => 1]) }}" default>
                                            @endif
                                            Browser Anda tidak mendukung pemutar video.
                                        </video>
                                        @unless ($f->caption_path)
                                            <p class="small text-muted"><i class="bi bi-badge-cc me-1" aria-hidden="true"></i>Video ini belum memiliki caption.</p>
                                        @endunless
                                    @elseif ($f->embedUrl())
                                        <div class="ratio ratio-16x9 mb-3">
                                            <iframe src="{{ $f->embedUrl() }}" title="Video: {{ $material->title }}" loading="lazy"
                                                    allow="accelerometer; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
                                        </div>
                                        <p class="small text-muted">Caption otomatis YouTube diaktifkan bila tersedia.</p>
                                    @elseif ($f->external_url)
                                        <a href="{{ $f->external_url }}" target="_blank" rel="noopener noreferrer" class="btn btn-primary">
                                            <i class="bi bi-play-btn me-1" aria-hidden="true"></i>Tonton video (tautan eksternal)
                                        </a>
                                    @endif
                                    @if ($f->transcript)
                                        <details class="mt-2"><summary class="fw-semibold">Transkrip video</summary><p class="text-pre mt-2">{{ $f->transcript }}</p></details>
                                    @endif
                                    @break
                            @endswitch
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- VIDEO BAHASA ISYARAT BISINDO DAN SIBI --}}
        @if ($signVideos->isNotEmpty())
            <section class="mt-4" aria-labelledby="sign-video-heading">
                <div class="mb-3">
                    <h2 id="sign-video-heading" class="h5 mb-1">
                        <i class="bi bi-hand-index-thumb me-2" aria-hidden="true"></i>
                        Video Bahasa Isyarat
                    </h2>
                    <p class="small text-muted mb-0">
                        Pelajari materi ini menggunakan video bahasa isyarat BISINDO atau SIBI.
                    </p>
                </div>

                <div class="row g-3">
                    @foreach (['bisindo' => 'BISINDO', 'sibi' => 'SIBI'] as $language => $label)
                        @php
                            $signVideo = $signVideos->get($language);
                        @endphp

                        @if ($signVideo)
                            @php
                                $videoExtension = strtolower(pathinfo($signVideo->video_path ?? '', PATHINFO_EXTENSION));
                                $videoMime = $videoExtension === 'webm' ? 'video/webm' : 'video/mp4';
                            @endphp

                            <div class="col-12">
                                <article class="card h-100">
                                    <div class="card-body">
                                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                                            <div>
                                                <span class="badge text-bg-primary mb-2">{{ $label }}</span>
                                                <h3 class="h6 mb-0">{{ $signVideo->title }}</h3>
                                            </div>
                                            <i class="bi bi-camera-video fs-4 text-primary" aria-hidden="true"></i>
                                        </div>

                                        @if ($signVideo->video_path)
                                            <video controls preload="metadata" class="w-100 rounded border mb-3">
                                                <source
                                                    src="{{ route('learning.sign-video', [$material, $signVideo]) }}"
                                                    type="{{ $videoMime }}">

                                                @if ($signVideo->caption_path)
                                                    <track
                                                        kind="captions"
                                                        srclang="id"
                                                        label="Bahasa Indonesia"
                                                        src="{{ route('learning.sign-video', [$material, $signVideo, 'caption' => 1]) }}"
                                                        default>
                                                @endif

                                                Browser Anda tidak mendukung pemutar video.
                                            </video>

                                            @unless ($signVideo->caption_path)
                                                <p class="small text-muted mb-3">
                                                    <i class="bi bi-badge-cc me-1" aria-hidden="true"></i>
                                                    Video ini belum memiliki subtitle.
                                                </p>
                                            @endunless
                                        @elseif ($signVideo->external_url)
                                            <a
                                                href="{{ $signVideo->external_url }}"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="btn btn-primary mb-3">
                                                <i class="bi bi-play-circle me-1" aria-hidden="true"></i>
                                                Tonton video {{ $label }}
                                                <i class="bi bi-box-arrow-up-right ms-1" aria-hidden="true"></i>
                                            </a>
                                        @else
                                            <p class="small text-muted mb-3">
                                                Video {{ $label }} belum tersedia.
                                            </p>
                                        @endif

                                        @if ($signVideo->transcript)
                                            <details class="mt-2">
                                                <summary class="fw-semibold">
                                                    <i class="bi bi-card-text me-1" aria-hidden="true"></i>
                                                    Baca transkrip {{ $label }}
                                                </summary>
                                                <div class="text-pre mt-3">{{ $signVideo->transcript }}</div>
                                            </details>
                                        @endif
                                    </div>
                                </article>
                            </div>
                        @endif
                    @endforeach
                </div>
            </section>
        @endif

        {{-- TANDAI MATERI SELESAI --}}
        @if ($student)
            <div class="card mt-4 complete-card">
                <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div>
                        @if ($progress?->isCompleted())
                            <p class="fw-bold mb-0"><i class="bi bi-check-circle-fill text-success me-1" aria-hidden="true"></i>Kamu sudah menyelesaikan materi ini.</p>
                            <p class="small text-muted mb-0">Boleh diulang kapan saja — mengulang membantu ingatan.</p>
                        @else
                            <p class="fw-bold mb-0">Sudah selesai mempelajari materi ini?</p>
                            <p class="small text-muted mb-0">Tandai selesai untuk mendapat poin usaha dan rekomendasi berikutnya.</p>
                        @endif
                    </div>
                    <form method="POST" action="{{ route('learning.complete', $material) }}">
                        @csrf
                        <button type="submit" class="btn {{ $progress?->isCompleted() ? 'btn-outline-success' : 'btn-success' }}">
                            <i class="bi bi-check2-circle me-1" aria-hidden="true"></i>{{ $progress?->isCompleted() ? 'Tandai sudah diulang' : 'Tandai selesai' }}
                        </button>
                    </form>
                </div>
            </div>
        @endif
    </div>

    {{-- SIDEBAR INFORMASI --}}
    <div class="col-lg-4">
        @if ($quizzes->isNotEmpty())
            <div class="card mb-3" style="background:var(--tone-sun)">
                <div class="card-body">
                    <h2 class="h6"><i class="bi bi-controller me-1" aria-hidden="true"></i>Latihan untuk materi ini</h2>
                    @foreach ($quizzes as $q)
                        @if ($student || $user->can('update', $q))
                            <a href="{{ $student ? route('student.practice.show', $q) : route('quizzes.show', $q) }}" class="d-block mb-1 fw-semibold">
                                <i class="bi {{ $q->isFlashcard() ? 'bi-card-heading' : 'bi-patch-question' }} me-1" aria-hidden="true"></i>{{ $q->title }}
                            </a>
                        @else
                            <span class="d-block mb-1 fw-semibold"><i class="bi {{ $q->isFlashcard() ? 'bi-card-heading' : 'bi-patch-question' }} me-1" aria-hidden="true"></i>{{ $q->title }}</span>
                        @endif
                    @endforeach
                </div>
            </div>
        @endif

        <div class="card mb-3">
            <div class="card-body">
                <h2 class="h6">Informasi materi</h2>
                <dl class="small mb-0">
                    <dt>Mata pelajaran</dt><dd>{{ $material->subject }}</dd>
                    <dt>Jenjang</dt><dd>{{ $material->levelLabel() }}</dd>
                    <dt>Kategori</dt><dd>{{ $material->category?->name ?? '—' }}</dd>
                    <dt>Tingkat kesulitan</dt><dd>{{ $material->difficultyLabel() }}@if($material->estimated_minutes) · ±{{ $material->estimated_minutes }} menit @endif</dd>
                    @if ($material->competencies->isNotEmpty())
                        <dt>Kompetensi</dt><dd>{{ $material->competencies->pluck('name')->implode(', ') }}</dd>
                    @endif
                    <dt>Cocok untuk kebutuhan</dt>
                    <dd>@forelse ($material->learningNeeds as $need)<a href="{{ route('learning.index', ['need' => $need->id]) }}" class="badge badge-soft text-decoration-none me-1 mb-1">{{ $need->name }}</a>@empty — @endforelse</dd>
                    <dt>Disusun oleh</dt><dd>{{ $material->author?->name ?? 'Tim INKLUSIA' }}</dd>
                    <dt>Diterbitkan</dt><dd>{{ $material->published_at?->translatedFormat('d F Y') ?? 'Belum diterbitkan' }}</dd>
                    <dt>Visibilitas</dt><dd>{{ $material->visibility === 'public' ? 'Publik (semua pengguna terdaftar)' : 'Khusus siswa tertentu' }}</dd>
                </dl>
            </div>
        </div>

        @if ($user->isStudent())
            <div class="card">
                <div class="card-body">
                    <h2 class="h6">Aktivitas untuk materi ini</h2>
                    @forelse ($activities as $activity)
                        <a href="{{ route('student.activities.show', $activity) }}" class="d-block mb-2">
                            <i class="bi bi-clipboard-check me-1" aria-hidden="true"></i>{{ $activity->title }}
                        </a>
                    @empty
                        <p class="small text-muted mb-0">Tidak ada aktivitas untuk materi ini.</p>
                    @endforelse
                </div>
            </div>
        @endif
    </div>
</div>

@if ($student)
    @include('partials.assistant-widget', ['material' => $material])
@endif
@endsection
