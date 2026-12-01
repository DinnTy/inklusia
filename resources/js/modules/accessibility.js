/**
 * Accessibility Tools: ukuran teks, kontras, jarak teks, font mudah dibaca,
 * garis bawah tautan, dan pengurangan animasi.
 * - Tamu: disimpan di localStorage.
 * - Pengguna login: disimpan ke akun (PUT /profile/accessibility).
 */
const STORAGE_KEY = 'inklusia-a11y';
const FLAG_CLASSES = {
    high_contrast: 'a11y-contrast',
    readable_font: 'a11y-readable',
    underline_links: 'a11y-underline',
    reduce_motion: 'a11y-reduce-motion',
    dyslexia_mode: 'a11y-dyslexia',
    reading_guide: 'a11y-guide',
};
const BOOL_KEYS = Object.keys(FLAG_CLASSES);
const DEFAULTS = {
    font_scale: 100, high_contrast: false, text_spacing: 'normal', readable_font: false,
    underline_links: false, reduce_motion: false, dyslexia_mode: false, reading_guide: false, tts_rate: 100,
};

function readLocal() {
    try {
        return JSON.parse(localStorage.getItem(STORAGE_KEY) || 'null');
    } catch (e) {
        return null;
    }
}

function writeLocal(settings) {
    try {
        localStorage.setItem(STORAGE_KEY, JSON.stringify(settings));
    } catch (e) {
        /* penyimpanan tidak tersedia — abaikan */
    }
}

export function applySettings(s) {
    const html = document.documentElement;
    html.style.setProperty('--a11y-scale', String((Number(s.font_scale) || 100) / 100));
    Object.entries(FLAG_CLASSES).forEach(([key, cls]) => html.classList.toggle(cls, !!s[key]));
    html.classList.toggle('a11y-spacing', s.text_spacing === 'wide');
    html.dataset.ttsRate = String(Number(s.tts_rate) || 100);
    initReadingGuide(!!s.reading_guide);
}

let guideEl = null;
function moveGuide(e) {
    if (guideEl) guideEl.style.top = `${e.clientY - 18}px`;
}
function initReadingGuide(on) {
    if (on && !guideEl) {
        guideEl = document.createElement('div');
        guideEl.className = 'reading-guide';
        guideEl.setAttribute('aria-hidden', 'true');
        document.body.appendChild(guideEl);
        document.addEventListener('mousemove', moveGuide);
        // Untuk pengguna keyboard: ikuti elemen yang sedang fokus.
        document.addEventListener('focusin', (e) => {
            if (!guideEl) return;
            const r = e.target.getBoundingClientRect();
            guideEl.style.top = `${r.top + r.height / 2 - 18}px`;
        });
    } else if (!on && guideEl) {
        document.removeEventListener('mousemove', moveGuide);
        guideEl.remove();
        guideEl = null;
    }
}

function collect(panel) {
    const s = {
        font_scale: Number(panel.querySelector('[name="font_scale"]:checked')?.value || 100),
        text_spacing: panel.querySelector('[name="text_spacing"]').checked ? 'wide' : 'normal',
        tts_rate: Number(panel.querySelector('[name="tts_rate"]')?.value || 100),
    };
    BOOL_KEYS.forEach((k) => { s[k] = !!panel.querySelector(`[name="${k}"]`)?.checked; });
    return s;
}

function fill(panel, s) {
    const scale = panel.querySelector(`[name="font_scale"][value="${s.font_scale}"]`);
    if (scale) scale.checked = true;
    panel.querySelector('[name="high_contrast"]').checked = !!s.high_contrast;
    panel.querySelector('[name="text_spacing"]').checked = s.text_spacing === 'wide';
    BOOL_KEYS.forEach((k) => {
        const el = panel.querySelector(`[name="${k}"]`);
        if (el) el.checked = !!s[k];
    });
    const rate = panel.querySelector('[name="tts_rate"]');
    if (rate) rate.value = s.tts_rate ?? 100;
    const label = panel.querySelector('[data-tts-rate-label]');
    if (label) label.textContent = `${s.tts_rate ?? 100}%`;
}

export function initAccessibility() {
    const panel = document.getElementById('a11yPanel');
    if (!panel) return;

    const saveUrl = panel.dataset.saveUrl;
    const status = panel.querySelector('[data-a11y-status]');
    let timer = null;

    // Tamu: pakai preferensi lokal bila ada.
    if (!saveUrl) {
        const local = readLocal();
        if (local) {
            applySettings(local);
            fill(panel, local);
        }
    }

    const announce = (msg) => { if (status) status.textContent = msg; };

    const persist = (settings) => {
        writeLocal(settings);
        if (!saveUrl) {
            announce('Preferensi disimpan di perangkat ini.');
            return;
        }
        clearTimeout(timer);
        timer = setTimeout(() => {
            window.axios.put(saveUrl, settings)
                .then(() => announce('Preferensi tersimpan di akun Anda.'))
                .catch(() => announce('Gagal menyimpan ke akun. Preferensi tetap aktif di perangkat ini.'));
        }, 400);
    };

    // Terapkan preferensi awal dari server (penggaris baca, kecepatan suara).
    applySettings(saveUrl ? collect(panel) : (readLocal() || collect(panel)));

    panel.addEventListener('input', (e) => {
        if (e.target.name === 'tts_rate') {
            const label = panel.querySelector('[data-tts-rate-label]');
            if (label) label.textContent = `${e.target.value}%`;
        }
    });

    panel.addEventListener('change', () => {
        const settings = collect(panel);
        applySettings(settings);
        persist(settings);
    });

    panel.querySelector('[data-a11y-reset]')?.addEventListener('click', () => {
        const defaults = { ...DEFAULTS };
        fill(panel, defaults);
        applySettings(defaults);
        persist(defaults);
    });
}
