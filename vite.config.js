import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

// Huruf Plus Jakarta Sans dimuat dari paket npm dan ikut dibangun ke public/build,
// jadi tidak ada permintaan ke Google Fonts atau CDN lain.
export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/js/validasi.js', 'resources/js/tema.js', 'resources/js/sidebar-geser.js', 'resources/js/datatable.js', 'resources/js/gradien.js', 'resources/js/peta-lokasi.js', 'resources/css/filament/staf/theme.css'],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
