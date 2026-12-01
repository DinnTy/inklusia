
export function initUi() {
    // Sapaan berdasarkan waktu
    const greeting = document.querySelector('[data-greeting]');

    if (greeting) {
        const hour = new Date().getHours();

        if (hour >= 4 && hour < 11) {
            greeting.textContent = 'Selamat pagi';
        } else if (hour >= 11 && hour < 15) {
            greeting.textContent = 'Selamat siang';
        } else if (hour >= 15 && hour < 18) {
            greeting.textContent = 'Selamat sore';
        } else {
            greeting.textContent = 'Selamat malam';
        }
    }

    // Tutup dropdown setelah memilih menu
    document.querySelectorAll('.dropdown-menu .dropdown-item').forEach((item) => {
        item.addEventListener('click', () => {
            const dropdown = item.closest('.dropdown');

            if (dropdown && window.bootstrap) {
                const toggle = dropdown.querySelector('[data-bs-toggle="dropdown"]');
                const instance = window.bootstrap.Dropdown.getInstance(toggle);

                if (instance) {
                    instance.hide();
                }
            }
        });
    });

    // Fokus ke konten utama melalui skip link
    document.querySelectorAll('.skip-link').forEach((link) => {
        link.addEventListener('click', () => {
            const target = document.querySelector(link.getAttribute('href'));

            if (target) {
                target.focus();
            }
        });
    });

    // Tombol cetak & select yang langsung mengirim form (tanpa atribut inline).
    document.querySelectorAll('[data-print]').forEach((b) => b.addEventListener('click', () => window.print()));
    document.querySelectorAll('[data-autosubmit]').forEach((el) => el.addEventListener('change', () => el.form?.submit()));

    // Form soal: tampilkan isian sesuai jenis soal.
    const qForm = document.querySelector('[data-question-form]');
    const typeSelect = qForm?.querySelector('[data-question-type]');
    if (typeSelect) {
        const sync = () => {
            const t = typeSelect.value;
            qForm.querySelectorAll('[data-type-block]').forEach((b) => { b.hidden = !b.dataset.typeBlock.split(' ').includes(t); });
            qForm.querySelectorAll('[data-only]').forEach((b) => { b.hidden = b.dataset.only !== t; });
            qForm.querySelector('[data-legend-mc]').hidden = t !== 'multiple_choice';
            qForm.querySelector('[data-legend-matching]').hidden = t !== 'matching';
            qForm.querySelector('[data-legend-ordering]').hidden = t !== 'ordering';
            // Radio "correct" di blok tersembunyi tidak ikut terkirim.
            qForm.querySelectorAll('input[name="correct"]').forEach((r) => { r.disabled = !!r.closest('[hidden]'); });
        };
        typeSelect.addEventListener('change', sync);
        sync();
    }
}
