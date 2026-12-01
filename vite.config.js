import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

// Vite 4 + laravel-vite-plugin 0.8: kompatibel dengan Node.js 18.8.0 / NPM 8.18.0.
export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
    ],
    build: {
        chunkSizeWarningLimit: 1200,
    },
});
