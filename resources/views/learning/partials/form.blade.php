{{--
    Form materi bersama (guru & admin).
    Variabel: $material, $categories, $action, $method, $students (opsional), $isAdmin
--}}
@php
    $formatFor = fn ($code) => $material->exists
        ? $material->formats->first(fn ($f) => $f->format->code === $code)
        : null;

    $limits = config('inklusia.upload_limits');

    $selectedNeeds = collect(old(
        'learning_needs',
        $material->exists ? $material->learningNeeds->pluck('id')->all() : []
    ))->map(fn ($v) => (int) $v)->all();

    $competencies = $competencies ?? \App\Models\Competency::orderBy('subject')
        ->orderBy('name')
        ->get();

    $selectedCompetencies = collect(old(
        'competencies',
        $material->exists ? $material->competencies->pluck('id')->all() : []
    ))->map(fn ($v) => (int) $v)->all();

    $stepRows = collect(old('steps', $material->stepList()))->values();
    $stepRows = $stepRows
        ->concat(array_fill(0, max(0, 3 - $stepRows->count()) + 1, [
            'title' => '',
            'body' => '',
        ]))
        ->take(12);

    $selectedStudents = collect(old(
        'students',
        $material->exists ? $material->students->pluck('id')->all() : []
    ))->map(fn ($v) => (int) $v)->all();

    // Video bahasa isyarat.
    $signVideos = $material->exists
        ? $material->signLanguageVideos->keyBy('language_type')
        : collect();

    $bisindo = $signVideos->get('bisindo');
    $sibi = $signVideos->get('sibi');
@endphp

<form method="POST" action="{{ $action }}" enctype="multipart/form-data" novalidate>
    @csrf

    @if ($method !== 'POST')
        @method($method)
    @endif

    <div class="row g-4">
        <div class="col-lg-8">

            {{-- INFORMASI MATERI --}}
            <div class="card mb-4">
                <div class="card-header">
                    <h2 class="h6 mb-0">Informasi materi</h2>
                </div>

                <div class="card-body">
                    <x-form.input
                        name="title"
                        label="Judul materi"
                        :value="$material->title"
                        required
                        maxlength="180"
                    />

                    <div class="row">
                        <div class="col-md-6">
                            <x-form.input
                                name="subject"
                                label="Mata pelajaran"
                                :value="$material->subject"
                                required
                                maxlength="100"
                                help="Contoh: Matematika, Bahasa Indonesia, IPA."
                            />
                        </div>

                        <div class="col-md-6">
                            <x-form.select
                                name="education_level"
                                label="Jenjang"
                                :options="\App\Support\EducationLevel::MATERIAL"
                                :value="$material->education_level"
                                required
                            />
                        </div>
                    </div>

                    <x-form.select
                        name="learning_category_id"
                        label="Kategori"
                        :options="$categories->pluck('name', 'id')->all()"
                        :value="$material->learning_category_id"
                        placeholder="Tanpa kategori"
                    />

                    <x-form.textarea
                        name="description"
                        label="Deskripsi singkat"
                        :value="$material->description"
                        rows="2"
                    />

                    <fieldset class="mb-0">
                        <legend class="fs-6 fw-semibold">
                            Cocok untuk kebutuhan dukungan belajar
                        </legend>

                        <p class="form-text mt-0">
                            Materi akan dikelompokkan berdasarkan pilihan ini
                            sehingga siswa dan orang tua mudah menemukan materi
                            yang sesuai.
                        </p>

                        <div class="row">
                            @foreach ($needs as $need)
                                <div class="col-md-6">
                                    <div class="form-check mb-2">
                                        <input
                                            class="form-check-input"
                                            type="checkbox"
                                            name="learning_needs[]"
                                            value="{{ $need->id }}"
                                            id="mn-{{ $need->id }}"
                                            @checked(in_array($need->id, $selectedNeeds, true))
                                        >

                                        <label
                                            class="form-check-label"
                                            for="mn-{{ $need->id }}"
                                        >
                                            <i class="bi {{ $need->icon }} me-1" aria-hidden="true"></i>
                                            {{ $need->name }}
                                        </label>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </fieldset>
                </div>
            </div>

            {{-- ADAPTASI PEMBELAJARAN --}}
            <div class="card mb-4">
                <div class="card-header">
                    <h2 class="h6 mb-0">
                        <i class="bi bi-sliders me-1" aria-hidden="true"></i>
                        Adaptasi pembelajaran
                    </h2>
                </div>

                <div class="card-body">
                    <p class="small text-muted">
                        Bagian ini dipakai mesin rekomendasi untuk mencocokkan
                        materi dengan preferensi dan perkembangan setiap siswa.
                    </p>

                    <div class="row">
                        <div class="col-md-6">
                            <x-form.select
                                name="difficulty_level"
                                label="Tingkat kesulitan"
                                :options="\App\Support\EducationLevel::DIFFICULTY"
                                :value="$material->difficulty_level ?? 1"
                                help="Siswa dinaikkan bertahap sesuai penguasaannya."
                            />
                        </div>

                        <div class="col-md-6">
                            <x-form.input
                                name="estimated_minutes"
                                type="number"
                                min="1"
                                max="240"
                                label="Perkiraan durasi (menit)"
                                :value="$material->estimated_minutes"
                            />
                        </div>
                    </div>

                    <fieldset class="mb-3">
                        <legend class="fs-6 fw-semibold">
                            Kompetensi yang dikembangkan
                        </legend>

                        @if ($competencies->isEmpty())
                            <p class="form-text mt-0">
                                Belum ada kompetensi. Tambahkan lewat menu
                                <a href="{{ route('competencies.index') }}">Kompetensi</a>.
                            </p>
                        @else
                            <div class="row" style="max-height: 220px; overflow:auto">
                                @foreach ($competencies as $c)
                                    <div class="col-md-6">
                                        <div class="form-check mb-2">
                                            <input
                                                class="form-check-input"
                                                type="checkbox"
                                                name="competencies[]"
                                                value="{{ $c->id }}"
                                                id="mc-{{ $c->id }}"
                                                @checked(in_array($c->id, $selectedCompetencies, true))
                                            >

                                            <label
                                                class="form-check-label"
                                                for="mc-{{ $c->id }}"
                                            >
                                                {{ $c->name }}
                                                <span class="text-muted small">
                                                    · {{ $c->subject }}
                                                </span>
                                            </label>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        @error('competencies')
                            <div class="text-danger small">{{ $message }}</div>
                        @enderror
                    </fieldset>

                    <x-form.textarea
                        name="simplified_content"
                        label="Versi bahasa sederhana"
                        :value="$material->simplified_content"
                        rows="5"
                        help="Tulis ulang inti materi dengan kalimat pendek dan kata sehari-hari. Ditampilkan untuk siswa yang memilih bahasa sederhana, dan menjadi sumber jawaban asisten Inko."
                    />

                    <fieldset>
                        <legend class="fs-6 fw-semibold">
                            Langkah belajar bertahap
                            <span class="fw-normal small text-muted">(opsional)</span>
                        </legend>

                        <p class="form-text mt-0">
                            Pecah materi menjadi langkah kecil. Siswa dapat
                            belajar satu langkah per layar.
                        </p>

                        <ol class="ps-3 mb-0" data-step-list>
                            @foreach ($stepRows as $i => $step)
                                <li class="mb-3">
                                    <label
                                        class="visually-hidden"
                                        for="step-title-{{ $i }}"
                                    >
                                        Judul langkah {{ $i + 1 }}
                                    </label>

                                    <input
                                        type="text"
                                        class="form-control form-control-sm mb-1"
                                        id="step-title-{{ $i }}"
                                        name="steps[{{ $i }}][title]"
                                        value="{{ $step['title'] ?? '' }}"
                                        placeholder="Judul langkah {{ $i + 1 }}"
                                        maxlength="150"
                                    >

                                    <label
                                        class="visually-hidden"
                                        for="step-body-{{ $i }}"
                                    >
                                        Isi langkah {{ $i + 1 }}
                                    </label>

                                    <textarea
                                        class="form-control form-control-sm"
                                        id="step-body-{{ $i }}"
                                        name="steps[{{ $i }}][body]"
                                        rows="2"
                                        placeholder="Isi langkah {{ $i + 1 }}"
                                        maxlength="3000"
                                    >{{ $step['body'] ?? '' }}</textarea>
                                </li>
                            @endforeach
                        </ol>

                        <p class="small text-muted mb-0">
                            Kosongkan isi langkah untuk menghapusnya.
                            Simpan untuk menambah baris kosong baru.
                        </p>
                    </fieldset>
                </div>
            </div>

            {{-- FORMAT MATERI --}}
            <div class="card mb-4">
                <div class="card-header">
                    <h2 class="h6 mb-0">Format materi</h2>
                </div>

                <div class="card-body">
                    <p class="small text-muted">
                        Sediakan beberapa format agar siswa dapat memilih
                        yang paling sesuai dengan preferensi belajarnya.
                        Minimal satu format wajib diisi.
                    </p>

                    <x-form.textarea
                        name="content"
                        label="Materi teks"
                        :value="$material->content"
                        rows="8"
                        help="Gunakan kalimat singkat dan langkah bertahap. Teks dapat dibacakan siswa dengan fitur suara."
                    />

                    <hr>

                    {{-- PDF --}}
                    @php $pdf = $formatFor('pdf'); @endphp

                    <x-form.input
                        name="pdf_file"
                        type="file"
                        label="Dokumen PDF"
                        accept="application/pdf"
                        :help="'Maks '.round($limits['pdf']/1024).' MB.'.($pdf ? ' File saat ini: '.$pdf->original_name : '')"
                    />

                    @if ($pdf)
                        <div class="form-check mb-3">
                            <input
                                class="form-check-input"
                                type="checkbox"
                                name="remove_formats[]"
                                value="pdf"
                                id="rm-pdf"
                            >
                            <label class="form-check-label small" for="rm-pdf">
                                Hapus PDF saat ini
                            </label>
                        </div>
                    @endif

                    <hr>

                    {{-- GAMBAR --}}
                    @php $image = $formatFor('image'); @endphp

                    <div class="row">
                        <div class="col-md-6">
                            <x-form.input
                                name="image_file"
                                type="file"
                                label="Gambar / ilustrasi"
                                accept="image/png,image/jpeg,image/webp"
                                :help="'JPG, PNG, atau WEBP. Maks '.round($limits['image']/1024).' MB.'.($image ? ' File saat ini: '.$image->original_name : '')"
                            />
                        </div>

                        <div class="col-md-6">
                            <x-form.input
                                name="image_alt"
                                label="Teks alternatif gambar"
                                :value="$image?->alt_text"
                                maxlength="255"
                                help="Wajib bila mengunggah gambar. Jelaskan isi gambar untuk pembaca layar."
                            />
                        </div>
                    </div>

                    @if ($image)
                        <div class="form-check mb-3">
                            <input
                                class="form-check-input"
                                type="checkbox"
                                name="remove_formats[]"
                                value="image"
                                id="rm-image"
                            >
                            <label class="form-check-label small" for="rm-image">
                                Hapus gambar saat ini
                            </label>
                        </div>
                    @endif

                    <hr>

                    {{-- AUDIO --}}
                    @php $audio = $formatFor('audio'); @endphp

                    <x-form.input
                        name="audio_file"
                        type="file"
                        label="Audio"
                        accept="audio/*"
                        :help="'MP3, WAV, OGG, atau M4A. Maks '.round($limits['audio']/1024).' MB.'.($audio ? ' File saat ini: '.$audio->original_name : '')"
                    />

                    <x-form.textarea
                        name="audio_transcript"
                        label="Transkrip audio"
                        :value="$audio?->transcript"
                        rows="3"
                        help="Disarankan agar materi audio juga dapat dibaca."
                    />

                    @if ($audio)
                        <div class="form-check mb-3">
                            <input
                                class="form-check-input"
                                type="checkbox"
                                name="remove_formats[]"
                                value="audio"
                                id="rm-audio"
                            >
                            <label class="form-check-label small" for="rm-audio">
                                Hapus audio saat ini
                            </label>
                        </div>
                    @endif

                    <hr>

                    {{-- VIDEO UMUM --}}
                    @php $video = $formatFor('video'); @endphp

                    <h3 class="h6 fw-bold">Video materi umum</h3>

                    <div class="row">
                        <div class="col-md-6">
                            <x-form.input
                                name="video_file"
                                type="file"
                                label="Unggah video"
                                accept="video/mp4,video/webm"
                                :help="'MP4/WEBM. Maks '.round($limits['video']/1024).' MB.'.($video?->original_name ? ' File saat ini: '.$video->original_name : '')"
                            />
                        </div>

                        <div class="col-md-6">
                            <x-form.input
                                name="video_url"
                                type="url"
                                label="atau tautan video"
                                :value="$video?->external_url"
                                placeholder="https://www.youtube.com/watch?v=..."
                                help="Tautan YouTube ditampilkan dalam mode privasi."
                            />
                        </div>
                    </div>

                    <x-form.input
                        name="caption_file"
                        type="file"
                        label="Caption / subtitle (WebVTT .vtt)"
                        accept=".vtt,text/vtt"
                        :help="'Untuk video yang diunggah.'.($video?->caption_path ? ' Caption sudah tersedia.' : '')"
                    />

                    <x-form.textarea
                        name="video_transcript"
                        label="Transkrip video"
                        :value="$video?->transcript"
                        rows="3"
                    />

                    @if ($video)
                        <div class="form-check mb-3">
                            <input
                                class="form-check-input"
                                type="checkbox"
                                name="remove_formats[]"
                                value="video"
                                id="rm-video"
                            >
                            <label class="form-check-label small" for="rm-video">
                                Hapus video saat ini
                            </label>
                        </div>
                    @endif

                    {{-- VIDEO BAHASA ISYARAT --}}
                    <hr class="my-4">

                    <div class="mb-3">
                        <h3 class="h6 fw-bold">
                            <i class="bi bi-hand-index-thumb me-1" aria-hidden="true"></i>
                            Video Bahasa Isyarat
                        </h3>

                        <p class="small text-muted">
                            Sediakan video BISINDO dan SIBI secara terpisah.
                            Setiap bahasa memiliki video, subtitle, dan
                            transkrip masing-masing.
                        </p>
                    </div>

                    @foreach ([
                        'bisindo' => [
                            'label' => 'BISINDO',
                            'description' => 'Bahasa Isyarat Indonesia',
                            'record' => $bisindo,
                        ],
                        'sibi' => [
                            'label' => 'SIBI',
                            'description' => 'Sistem Isyarat Bahasa Indonesia',
                            'record' => $sibi,
                        ],
                    ] as $language => $config)

                        @php
                            $signVideo = $config['record'];
                        @endphp

                        <div class="border rounded-3 p-3 mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div>
                                    <h4 class="h6 fw-bold mb-1">
                                        {{ $config['label'] }}
                                    </h4>

                                    <p class="small text-muted mb-0">
                                        {{ $config['description'] }}
                                    </p>
                                </div>

                                @if ($signVideo)
                                    <span class="badge bg-success">
                                        Tersimpan
                                    </span>
                                @else
                                    <span class="badge bg-secondary">
                                        Belum tersedia
                                    </span>
                                @endif
                            </div>

                            <label
                                class="form-label"
                                for="sign-title-{{ $language }}"
                            >
                                Judul video
                            </label>

                            <input
                                type="text"
                                class="form-control mb-3"
                                id="sign-title-{{ $language }}"
                                name="sign_videos[{{ $language }}][title]"
                                value="{{ old('sign_videos.'.$language.'.title', $signVideo?->title ?? 'Video '.$config['label']) }}"
                                maxlength="180"
                            >

                            <label
                                class="form-label"
                                for="sign-file-{{ $language }}"
                            >
                                Unggah video MP4 / WEBM
                            </label>

                            <input
                                type="file"
                                class="form-control mb-2"
                                id="sign-file-{{ $language }}"
                                name="sign_videos[{{ $language }}][file]"
                                accept="video/mp4,video/webm"
                            >

                            @if ($signVideo?->video_path)
                                <p class="small text-success mb-3">
                                    <i class="bi bi-check-circle" aria-hidden="true"></i>
                                    Video sudah tersedia. Unggah file baru
                                    jika ingin menggantinya.
                                </p>
                            @endif

                            <div class="text-center text-muted small my-2">
                                ATAU
                            </div>

                            <label
                                class="form-label"
                                for="sign-url-{{ $language }}"
                            >
                                Tautan video
                            </label>

                            <input
                                type="url"
                                class="form-control mb-3"
                                id="sign-url-{{ $language }}"
                                name="sign_videos[{{ $language }}][url]"
                                value="{{ old('sign_videos.'.$language.'.url', $signVideo?->external_url) }}"
                                placeholder="https://www.youtube.com/watch?v=..."
                            >

                            <label
                                class="form-label"
                                for="sign-caption-{{ $language }}"
                            >
                                Subtitle / caption WebVTT
                            </label>

                            <input
                                type="file"
                                class="form-control mb-2"
                                id="sign-caption-{{ $language }}"
                                name="sign_videos[{{ $language }}][caption]"
                                accept=".vtt,text/vtt"
                            >

                            @if ($signVideo?->caption_path)
                                <p class="small text-success mb-3">
                                    Subtitle sudah tersedia.
                                </p>
                            @endif

                            <label
                                class="form-label"
                                for="sign-transcript-{{ $language }}"
                            >
                                Transkrip / penjelasan video
                            </label>

                            <textarea
                                class="form-control"
                                id="sign-transcript-{{ $language }}"
                                name="sign_videos[{{ $language }}][transcript]"
                                rows="3"
                                placeholder="Tuliskan penjelasan isi video..."
                            >{{ old('sign_videos.'.$language.'.transcript', $signVideo?->transcript) }}</textarea>

                            <div class="form-text">
                                Data {{ $config['label'] }} disimpan secara
                                terpisah dari bahasa isyarat lainnya.
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- SIDEBAR --}}
        <div class="col-lg-4">

            {{-- PUBLIKASI --}}
            <div class="card mb-4">
                <div class="card-header">
                    <h2 class="h6 mb-0">Publikasi & akses</h2>
                </div>

                <div class="card-body">
                    @if ($isAdmin)
                        <input
                            type="hidden"
                            name="visibility"
                            value="public"
                        >

                        <p class="small text-muted">
                            Materi admin selalu bersifat
                            <strong>publik</strong> bagi seluruh pengguna
                            terdaftar.
                        </p>
                    @else
                        <x-form.select
                            name="visibility"
                            label="Visibilitas"
                            :value="$material->visibility"
                            required
                            :options="[
                                'assigned' => 'Khusus siswa tertentu',
                                'public' => 'Publik (semua pengguna terdaftar)'
                            ]"
                            data-toggle-target="#student-picker"
                            data-toggle-value="assigned"
                        />
                    @endif

                    <x-form.checkbox
                        name="is_published"
                        label="Terbitkan materi"
                        :checked="$material->is_published"
                        help="Materi draf hanya terlihat oleh pembuatnya."
                    />
                </div>
            </div>

            {{-- BAGIKAN KE SISWA --}}
            @unless ($isAdmin)
                <div class="card mb-4" id="student-picker">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h2 class="h6 mb-0">Bagikan ke siswa</h2>

                        @if ($students->isNotEmpty())
                            <button
                                type="button"
                                class="btn btn-sm btn-link p-0"
                                data-check-all=".student-check"
                            >
                                Pilih semua
                            </button>
                        @endif
                    </div>

                    <div class="card-body">
                        @forelse ($students as $student)
                            <div class="form-check mb-2">
                                <input
                                    class="form-check-input student-check"
                                    type="checkbox"
                                    name="students[]"
                                    value="{{ $student->id }}"
                                    id="st-{{ $student->id }}"
                                    @checked(in_array($student->id, $selectedStudents, true))
                                >

                                <label
                                    class="form-check-label"
                                    for="st-{{ $student->id }}"
                                >
                                    {{ $student->full_name }}

                                    <span class="d-block small text-muted">
                                        {{ $student->levelLabel() }}
                                        {{ $student->preferredFormat
                                            ? ' • suka format '.strtolower($student->preferredFormat->name)
                                            : '' }}
                                    </span>
                                </label>
                            </div>
                        @empty
                            <p class="small text-muted mb-0">
                                Belum ada siswa yang ditugaskan kepada Anda.
                                Hubungi admin untuk penugasan.
                            </p>
                        @endforelse

                        @error('students')
                            <div class="text-danger small mt-2">
                                {{ $message }}
                            </div>
                        @enderror
                    </div>
                </div>
            @endunless

            {{-- TOMBOL --}}
            <div class="d-grid gap-2">
                <button
                    type="submit"
                    class="btn btn-primary btn-lg"
                >
                    <i class="bi bi-save me-1" aria-hidden="true"></i>
                    Simpan materi
                </button>

                <a
                    href="{{ url()->previous() }}"
                    class="btn btn-outline-secondary"
                >
                    Batal
                </a>
            </div>
        </div>
    </div>
</form>
