/**
 * Pemutar latihan interaktif. Tanpa JavaScript, form tetap terkirim biasa (progressive enhancement).
 * Kunci jawaban tidak pernah ada di halaman: penilaian sepenuhnya di server.
 */
function initOrdering(root) {
    const list = root.querySelector('[data-order-list]');
    if (!list) return;
    const status = root.querySelector('[data-order-status]');
    const announce = (item) => {
        const items = Array.from(list.children);
        const pos = items.indexOf(item) + 1;
        if (status) status.textContent = `${item.querySelector('[data-order-label]').textContent} sekarang di urutan ${pos} dari ${items.length}.`;
    };

    list.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-move]');
        if (!btn) return;
        const item = btn.closest('.order-item');
        if (btn.dataset.move === 'up' && item.previousElementSibling) list.insertBefore(item, item.previousElementSibling);
        if (btn.dataset.move === 'down' && item.nextElementSibling) list.insertBefore(item.nextElementSibling, item);
        btn.focus();
        announce(item);
    });

    // Drag-and-drop (mouse) sebagai cara tambahan; tombol panah tetap tersedia.
    let dragged = null;
    list.addEventListener('dragstart', (e) => {
        dragged = e.target.closest('.order-item');
        dragged?.classList.add('dragging');
        e.dataTransfer.effectAllowed = 'move';
    });
    list.addEventListener('dragend', () => {
        if (dragged) { dragged.classList.remove('dragging'); announce(dragged); }
        dragged = null;
    });
    list.addEventListener('dragover', (e) => {
        e.preventDefault();
        const over = e.target.closest('.order-item');
        if (!dragged || !over || over === dragged) return;
        const rect = over.getBoundingClientRect();
        const after = e.clientY > rect.top + rect.height / 2;
        list.insertBefore(dragged, after ? over.nextElementSibling : over);
    });
}

function renderFeedback(box, data) {
    box.classList.remove('d-none', 'is-correct', 'is-wrong');
    box.classList.add(data.correct ? 'is-correct' : 'is-wrong');
    box.replaceChildren();
    const add = (strong, text) => {
        if (!text) return;
        const p = document.createElement('p');
        p.className = 'mb-1';
        if (strong) {
            const s = document.createElement('strong');
            s.textContent = `${strong}: `;
            p.appendChild(s);
        } else {
            p.classList.add('fw-bold');
        }
        p.appendChild(document.createTextNode(text));
        box.appendChild(p);
    };
    add(null, data.message);
    add('Petunjuk', data.hint);
    add('Penjelasan', data.explanation);
    box.focus();
}

export function initQuiz() {
    const root = document.querySelector('[data-quiz]');
    if (!root || !window.axios) return;
    initOrdering(root);

    const form = root.querySelector('[data-quiz-form]');
    const feedback = root.querySelector('[data-feedback]');
    const submit = root.querySelector('[data-submit]');
    const next = root.querySelector('[data-next]');
    const hintBtn = root.querySelector('[data-hint]');
    const hintBox = root.querySelector('[data-hint-box]');
    const usedHint = root.querySelector('[data-used-hint]');

    form.addEventListener('submit', (e) => {
        e.preventDefault();
        const fd = new FormData(form);
        if (root.dataset.type !== 'ordering' && root.dataset.type !== 'matching' && !fd.get('option')) {
            renderFeedback(feedback, { correct: false, message: 'Pilih salah satu jawaban dulu, ya.' });
            return;
        }
        submit.disabled = true;
        window.axios.post(form.action, fd, { headers: { Accept: 'application/json' } })
            .then(({ data }) => {
                renderFeedback(feedback, data);
                if (data.settled) {
                    hintBox?.classList.add('d-none');
                    submit.classList.add('d-none');
                    hintBtn?.classList.add('d-none');
                    form.querySelectorAll('input, select, [data-move]').forEach((el) => { if (el.type !== 'hidden') el.disabled = true; });
                    next.classList.remove('d-none');
                    next.focus();
                } else {
                    submit.disabled = false;
                    submit.textContent = 'Coba lagi';
                }
            })
            .catch((err) => {
                submit.disabled = false;
                const msg = err.response?.status === 409 ? 'Soal ini sudah dijawab. Lanjut ke soal berikutnya.' : 'Jawaban belum terkirim. Periksa koneksi lalu coba lagi.';
                renderFeedback(feedback, { correct: false, message: msg });
                if (err.response?.status === 409) next.classList.remove('d-none');
            });
    });

    hintBtn?.addEventListener('click', () => {
        hintBtn.disabled = true;
        window.axios.post(root.dataset.hintUrl).then(({ data }) => {
            hintBox.classList.remove('d-none');
            hintBox.replaceChildren();
            const s = document.createElement('strong');
            s.textContent = 'Petunjuk: ';
            hintBox.append(s, document.createTextNode(data.hint));
            if (usedHint) usedHint.value = '1';
        }).catch(() => { hintBtn.disabled = false; });
    });
}

export function initFlashcards() {
    const root = document.querySelector('[data-flashcards]');
    if (!root || !window.axios) return;
    let cards = [];
    try { cards = JSON.parse(root.dataset.cards || '[]'); } catch (e) { return; }
    const card = root.querySelector('[data-fc-card]');
    const front = root.querySelector('[data-fc-front]');
    const back = root.querySelector('[data-fc-back]');
    const counter = root.querySelector('[data-fc-counter]');
    const actions = root.querySelector('[data-fc-actions]');
    const status = root.querySelector('[data-fc-status]');
    const finish = root.querySelector('[data-fc-finish]');
    let i = 0;
    let flipped = false;

    const setActive = () => {
        front.toggleAttribute('data-fc-active-text', !flipped);
        back.toggleAttribute('data-fc-active-text', flipped);
    };
    const show = () => {
        if (i >= cards.length) {
            card.hidden = true;
            root.querySelector('[data-fc-flip]').hidden = true;
            actions.hidden = true;
            finish.hidden = false;
            finish.querySelector('button').focus();
            counter.textContent = `${cards.length} dari ${cards.length} kartu`;
            return;
        }
        flipped = false;
        card.classList.remove('flipped');
        card.setAttribute('aria-pressed', 'false');
        front.textContent = cards[i].front;
        back.textContent = cards[i].back || '';
        actions.hidden = true;
        counter.textContent = `Kartu ${i + 1} dari ${cards.length}`;
        setActive();
    };
    const flip = () => {
        flipped = !flipped;
        card.classList.toggle('flipped', flipped);
        card.setAttribute('aria-pressed', String(flipped));
        status.textContent = flipped ? `Belakang: ${cards[i]?.back || ''}` : `Depan: ${cards[i]?.front || ''}`;
        if (flipped) actions.hidden = false;
        setActive();
    };
    card.addEventListener('click', flip);
    card.addEventListener('keydown', (e) => {
        if (e.key === ' ' || e.key === 'Enter') { e.preventDefault(); flip(); }
    });
    root.querySelector('[data-fc-flip]').addEventListener('click', flip);
    actions.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-fc-mark]');
        if (!btn) return;
        const known = btn.dataset.fcMark === '1';
        actions.querySelectorAll('button').forEach((b) => { b.disabled = true; });
        window.axios.post(root.dataset.answerUrl, { question_id: cards[i].id, known: known ? 1 : 0 }, { headers: { Accept: 'application/json' } })
            .catch(() => {})
            .finally(() => {
                status.textContent = known ? 'Bagus! Kartu ditandai sudah diingat.' : 'Tidak apa-apa, kartu ini bisa diulang lain kali.';
                actions.querySelectorAll('button').forEach((b) => { b.disabled = false; });
                i++;
                show();
                card.focus();
            });
    });
    show();
}
