/**
 * Tanya Inko — antarmuka obrolan. Teks ditampilkan dengan textContent (aman dari XSS).
 */
import { speak } from './learning';

export function initAssistant() {
    document.querySelectorAll('[data-assistant]').forEach((root) => {
        const form = root.querySelector('[data-assistant-form]');
        const log = root.querySelector('[data-assistant-log]');
        const input = form?.querySelector('textarea');
        if (!form || !log || !input || !window.axios) return;

        const add = (role, text) => {
            const div = document.createElement('div');
            div.className = `inko-msg ${role === 'user' ? 'me' : 'bot'}`;
            const who = document.createElement('span');
            who.className = 'visually-hidden';
            who.textContent = role === 'user' ? 'Kamu: ' : 'Inko: ';
            div.append(who, document.createTextNode(text));
            if (role !== 'user' && 'speechSynthesis' in window) {
                const b = document.createElement('button');
                b.type = 'button';
                b.className = 'btn btn-link btn-sm p-0 ms-2 align-baseline';
                b.innerHTML = '<i class="bi bi-volume-up" aria-hidden="true"></i><span class="visually-hidden">Dengarkan jawaban Inko</span>';
                b.addEventListener('click', () => speak(text));
                div.appendChild(b);
            }
            log.appendChild(div);
            log.scrollTop = log.scrollHeight;
        };

        if (!log.children.length) add('bot', 'Halo! Aku Inko. Mau aku bantu apa hari ini?');

        const send = (message) => {
            if (!message.trim()) return;
            add('user', message);
            input.value = '';
            const typing = document.createElement('div');
            typing.className = 'inko-msg bot typing';
            typing.textContent = 'Inko sedang berpikir…';
            log.appendChild(typing);
            window.axios.post(root.dataset.url, {
                message,
                material: root.dataset.material || null,
                attempt_id: root.dataset.attempt || null,
                question_id: root.dataset.question || null,
            }).then(({ data }) => {
                typing.remove();
                add('bot', data.reply);
            }).catch((err) => {
                typing.remove();
                add('bot', err.response?.data?.reply || 'Maaf, Inko belum bisa menjawab sekarang. Coba lagi sebentar lagi.');
            });
        };

        form.addEventListener('submit', (e) => { e.preventDefault(); send(input.value); });
        input.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); send(input.value); }
        });
        root.querySelectorAll('[data-assistant-chip]').forEach((chip) => chip.addEventListener('click', () => send(chip.textContent.trim())));
    });
}
