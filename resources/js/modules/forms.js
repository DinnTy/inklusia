/**
 * Perilaku form umum: status loading saat submit, konfirmasi aksi berbahaya,
 * dan tampil/sembunyi bagian form yang bergantung pada pilihan lain.
 */
export function initForms() {
    // Konfirmasi sebelum hapus / aksi permanen.
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (!window.confirm(form.dataset.confirm)) {
                e.preventDefault();
                e.stopImmediatePropagation();
            }
        });
    });

    // Loading state: nonaktifkan tombol submit agar tidak terkirim dua kali.
    document.querySelectorAll('form').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (e.defaultPrevented || form.hasAttribute('data-ajax')) return;
            form.querySelectorAll('button[type="submit"]').forEach((btn) => {
                btn.disabled = true;
                btn.setAttribute('aria-busy', 'true');
                if (!btn.dataset.noSpinner) {
                    btn.insertAdjacentHTML('afterbegin', '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>');
                }
            });
        });
    });

    // Elemen dengan data-toggle-target="#id" menampilkan target saat dicentang/dipilih.
    document.querySelectorAll('[data-toggle-target]').forEach((input) => {
        const target = document.querySelector(input.dataset.toggleTarget);
        if (!target) return;
        const showWhen = input.dataset.toggleValue;
        const sync = () => {
            const visible = input.type === 'checkbox' ? input.checked : input.value === showWhen;
            target.hidden = !visible;
        };
        input.addEventListener('change', sync);
        sync();
    });

    // Pilih semua checkbox dalam grup.
    document.querySelectorAll('[data-check-all]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const boxes = document.querySelectorAll(btn.dataset.checkAll);
            const allChecked = [...boxes].every((b) => b.checked);
            boxes.forEach((b) => { b.checked = !allChecked; });
        });
    });

    // Filter guru berdasarkan anak (form konsultasi orang tua).
    const childSelect = document.querySelector('[data-child-select]');
    const teacherSelect = document.querySelector('[data-teacher-select]');
    if (childSelect && teacherSelect) {
        let map = {};
        try { map = JSON.parse(teacherSelect.dataset.assignments || '{}'); } catch (e) { map = {}; }
        const selected = teacherSelect.dataset.selected;
        const render = () => {
            const teachers = map[childSelect.value] || [];
            teacherSelect.innerHTML = '';
            const placeholder = new Option(teachers.length ? 'Pilih guru' : 'Belum ada guru yang ditugaskan', '');
            teacherSelect.add(placeholder);
            teachers.forEach((t) => teacherSelect.add(new Option(`${t.name}${t.subject ? ' — ' + t.subject : ''}`, t.id, false, String(t.id) === selected)));
            teacherSelect.disabled = teachers.length === 0;
        };
        childSelect.addEventListener('change', render);
        render();
    }
}

// Pulihkan tombol bila halaman dibuka kembali dari cache riwayat (tombol Back).
window.addEventListener('pageshow', (e) => {
    if (!e.persisted) return;
    document.querySelectorAll('button[aria-busy="true"]').forEach((btn) => {
        btn.disabled = false;
        btn.removeAttribute('aria-busy');
        btn.querySelector('.spinner-border')?.remove();
    });
});
