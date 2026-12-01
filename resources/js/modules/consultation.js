/**
 * Teacher Connect: gulir otomatis ke pesan terbaru & polling jumlah notifikasi.
 */
export function initConsultation() {
    const thread = document.querySelector('[data-chat-thread]');
    if (thread) {
        thread.scrollTop = thread.scrollHeight;
    }

    // Shortcut Ctrl/Cmd + Enter untuk mengirim pesan.
    document.querySelectorAll('textarea[data-submit-shortcut]').forEach((ta) => {
        ta.addEventListener('keydown', (e) => {
            if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
                e.preventDefault();
                ta.form?.requestSubmit();
            }
        });
    });

    // Badge notifikasi diperbarui setiap 60 detik (GET /api/notifications, cookie sesi).
    const badge = document.querySelector('[data-notification-badge]');
    const pollUrl = badge?.dataset.pollUrl;
    if (!badge || !pollUrl) return;

    const refresh = () => {
        if (document.hidden) return;
        window.axios.get(pollUrl)
            .then(({ data }) => {
                const count = Number(data.unread || 0);
                badge.textContent = count > 99 ? '99+' : String(count);
                badge.hidden = count === 0;
                const sr = document.querySelector('[data-notification-sr]');
                if (sr) sr.textContent = `${count} notifikasi belum dibaca`;
            })
            .catch(() => { /* abaikan: polling bersifat tambahan */ });
    };
    setInterval(refresh, 60000);
}
