/**
 * Fitur belajar: text-to-speech (semua tombol [data-speak-target]), speech-to-text ([data-dictate-target]),
 * langkah demi langkah ([data-stepper]), dan pelacak durasi belajar ([data-study-tracker]).
 * Semuanya memakai API bawaan browser (gratis, tanpa layanan eksternal).
 */
function ttsRate() {
    return (Number(document.documentElement.dataset.ttsRate) || 100) / 100;
}

export function speak(text, onEnd) {
    if (!('speechSynthesis' in window) || !text) return false;
    window.speechSynthesis.cancel();
    const utter = new SpeechSynthesisUtterance(text);
    utter.lang = 'id-ID';
    utter.rate = ttsRate();
    const voice = window.speechSynthesis.getVoices().find((v) => v.lang && v.lang.toLowerCase().startsWith('id'));
    if (voice) utter.voice = voice;
    utter.onend = onEnd || null;
    utter.onerror = onEnd || null;
    window.speechSynthesis.speak(utter);
    return true;
}

function initSpeak() {
    const supported = 'speechSynthesis' in window;
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-speak-target],[data-speak-text]');
        if (!btn) return;
        const label = btn.querySelector('[data-speak-label]');
        const reset = () => {
            btn.setAttribute('aria-pressed', 'false');
            if (label) label.textContent = label.dataset.default || 'Dengarkan';
        };
        if (!supported) {
            if (label) label.textContent = 'Baca suara tidak didukung browser';
            return;
        }
        if (btn.getAttribute('aria-pressed') === 'true') {
            window.speechSynthesis.cancel();
            reset();
            return;
        }
        const text = btn.dataset.speakText || document.querySelector(btn.dataset.speakTarget)?.innerText || '';
        if (speak(text, reset)) {
            btn.setAttribute('aria-pressed', 'true');
            if (label) label.textContent = 'Hentikan';
        }
    });
    if (!supported) {
        document.querySelectorAll('[data-speak-target]').forEach((b) => {
            b.disabled = true;
            b.title = 'Browser Anda belum mendukung fitur baca suara.';
        });
    }
}

function initDictate() {
    const Recognition = window.SpeechRecognition || window.webkitSpeechRecognition;
    const buttons = document.querySelectorAll('[data-dictate-target]');
    if (!Recognition || !buttons.length) return; // Tombol tetap tersembunyi bila tidak didukung.

    buttons.forEach((btn) => {
        btn.hidden = false;
        const label = btn.querySelector('[data-dictate-label]');
        let rec = null;
        btn.addEventListener('click', () => {
            const field = document.querySelector(btn.dataset.dictateTarget);
            if (!field) return;
            if (rec) {
                rec.stop();
                return;
            }
            rec = new Recognition();
            rec.lang = 'id-ID';
            rec.interimResults = false;
            rec.onresult = (ev) => {
                const said = Array.from(ev.results).map((r) => r[0].transcript).join(' ');
                field.value = (field.value ? `${field.value.trim()} ` : '') + said;
                field.dispatchEvent(new Event('input', { bubbles: true }));
            };
            rec.onend = () => {
                rec = null;
                btn.setAttribute('aria-pressed', 'false');
                if (label) label.textContent = 'Bicara';
                field.focus();
            };
            rec.onerror = rec.onend;
            rec.start();
            btn.setAttribute('aria-pressed', 'true');
            if (label) label.textContent = 'Mendengarkan… (tekan untuk berhenti)';
        });
    });
}

function initStepper() {
    document.querySelectorAll('[data-stepper]').forEach((root) => {
        const steps = Array.from(root.querySelectorAll('[data-step]'));
        if (steps.length < 2) return;
        const nav = root.querySelector('[data-step-nav]');
        const counter = root.querySelector('[data-step-counter]');
        const prev = root.querySelector('[data-step-prev]');
        const next = root.querySelector('[data-step-next]');
        let i = 0;
        const show = (focus) => {
            steps.forEach((s, k) => { s.hidden = k !== i; });
            prev.disabled = i === 0;
            next.disabled = i === steps.length - 1;
            if (counter) counter.textContent = `Langkah ${i + 1} dari ${steps.length}`;
            if (focus) steps[i].setAttribute('tabindex', '-1') || steps[i].focus();
        };
        nav.hidden = false;
        prev.addEventListener('click', () => { if (i > 0) { i--; show(true); } });
        next.addEventListener('click', () => { if (i < steps.length - 1) { i++; show(true); } });
        show(false);
    });
}

/** Kirim durasi belajar tiap 30 detik saat tab terlihat. */
function initTracker() {
    const root = document.querySelector('[data-study-tracker]');
    if (!root || !window.axios) return;
    const url = root.dataset.heartbeatUrl;
    let last = Date.now();
    const send = () => {
        const seconds = Math.round((Date.now() - last) / 1000);
        last = Date.now();
        if (document.visibilityState !== 'visible' || seconds < 5) return;
        window.axios.post(url, { seconds: Math.min(seconds, 60) }).catch(() => {});
    };
    setInterval(send, 30000);
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'hidden') send();
        else last = Date.now();
    });
}

export function initLearning() {
    initSpeak();
    initDictate();
    initStepper();
    initTracker();
}
