@props(['settings', 'saveUrl' => null])

<button type="button" class="a11y-fab" data-bs-toggle="offcanvas" data-bs-target="#a11yPanel" aria-controls="a11yPanel"
        aria-label="Buka pengaturan aksesibilitas" title="Pengaturan aksesibilitas">
    <i class="bi bi-universal-access" aria-hidden="true"></i>
</button>

<div class="offcanvas offcanvas-end" tabindex="-1" id="a11yPanel" aria-labelledby="a11yPanelTitle"
     @if ($saveUrl) data-save-url="{{ $saveUrl }}" @endif>
    <div class="offcanvas-header border-bottom">
        <h2 class="offcanvas-title h5" id="a11yPanelTitle"><i class="bi bi-universal-access me-2" aria-hidden="true"></i>Aksesibilitas</h2>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Tutup pengaturan aksesibilitas"></button>
    </div>
    <div class="offcanvas-body">
        <p class="small text-muted">
            Perubahan langsung diterapkan.
            {{ $saveUrl ? 'Preferensi tersimpan otomatis di akun Anda.' : 'Masuk untuk menyimpan preferensi ke akun Anda.' }}
        </p>

        <fieldset class="mb-4">
            <legend class="h6">Ukuran teks</legend>
            <div class="btn-group w-100" role="group">
                @foreach ([100 => 'A', 115 => 'A+', 130 => 'A++', 150 => 'A+++'] as $scale => $label)
                    <input type="radio" class="btn-check" name="font_scale" id="fs-{{ $scale }}" value="{{ $scale }}" @checked($settings['font_scale'] == $scale)>
                    <label class="btn btn-outline-primary" for="fs-{{ $scale }}">{{ $label }}<span class="visually-hidden"> ({{ $scale }} persen)</span></label>
                @endforeach
            </div>
        </fieldset>

        <fieldset>
            <legend class="h6">Tampilan</legend>
            @foreach ([
                'high_contrast' => ['Kontras tinggi', 'Latar hitam, teks putih, tautan kuning.'],
                'text_spacing' => ['Jarak teks lebih lebar', 'Spasi baris, huruf, dan kata diperlebar.'],
                'readable_font' => ['Huruf mudah dibaca', 'Menggunakan font Atkinson Hyperlegible.'],
                'underline_links' => ['Garis bawahi tautan', 'Tautan lebih mudah dikenali.'],
                'reduce_motion' => ['Kurangi animasi', 'Mematikan transisi dan animasi.'],
                'dyslexia_mode' => ['Mode ramah disleksia', 'Huruf jelas, spasi lebar, baris pendek, latar krem, rata kiri.'],
                'reading_guide' => ['Penggaris baca', 'Garis bantu yang mengikuti kursor agar tidak kehilangan baris.'],
            ] as $key => [$label, $help])
                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" role="switch" id="a11y-{{ $key }}" name="{{ $key }}"
                           aria-describedby="a11y-{{ $key }}-help"
                           @checked($key === 'text_spacing' ? $settings['text_spacing'] === 'wide' : $settings[$key])>
                    <label class="form-check-label fw-semibold" for="a11y-{{ $key }}">{{ $label }}</label>
                    <div id="a11y-{{ $key }}-help" class="form-text">{{ $help }}</div>
                </div>
            @endforeach
        </fieldset>

        <fieldset class="mb-4">
            <legend class="h6">Kecepatan suara (baca teks)</legend>
            <label for="a11y-tts_rate" class="form-label small">Lambat — Cepat: <span data-tts-rate-label>{{ $settings['tts_rate'] ?? 100 }}%</span></label>
            <input type="range" class="form-range" min="50" max="150" step="10" id="a11y-tts_rate" name="tts_rate" value="{{ $settings['tts_rate'] ?? 100 }}" data-speak-rate>
            <button type="button" class="btn btn-sm btn-outline-primary" data-speak-text="Halo! Ini contoh kecepatan suara yang kamu pilih."><i class="bi bi-volume-up me-1" aria-hidden="true"></i>Coba suara</button>
        </fieldset>

        <button type="button" class="btn btn-outline-secondary w-100" data-a11y-reset>
            <i class="bi bi-arrow-counterclockwise me-1" aria-hidden="true"></i>Kembalikan ke pengaturan awal
        </button>
        <p class="small mt-3 mb-0" role="status" aria-live="polite" data-a11y-status></p>
        <hr>
        <p class="small text-muted mb-0">
            Navigasi keyboard: <kbd>Tab</kbd> untuk berpindah, <kbd>Enter</kbd> untuk memilih, <kbd>Esc</kbd> untuk menutup panel.
        </p>
    </div>
</div>
