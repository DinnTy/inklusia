import axios from 'axios';

window.axios = axios;
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
window.axios.defaults.headers.common['Accept'] = 'application/json';
// Cookie sesi + XSRF-TOKEN untuk endpoint /api yang memakai Sanctum stateful.
window.axios.defaults.withCredentials = true;
window.axios.defaults.withXSRFToken = true;

const token = document.querySelector('meta[name="csrf-token"]');
if (token) {
    window.axios.defaults.headers.common['X-CSRF-TOKEN'] = token.content;
}
