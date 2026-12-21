import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';
import { networkInterfaces } from 'node:os';

// Alamat IP komputer ini di jaringan lokal, dipakai perangkat lain untuk memuat CSS dan JS
// dari server Vite. Adapter virtual dilewati; VITE_DEV_HOST menimpanya jika salah pilih.
function alamatLan() {
    const kandidat = Object.entries(networkInterfaces())
        .filter(([nama]) => !/vethernet|virtual|vmware|wsl|docker|loopback/i.test(nama))
        .flatMap(([, daftar]) => daftar)
        .filter((a) => a.family === 'IPv4' && !a.internal && !a.address.startsWith('169.254.'));

    return process.env.VITE_DEV_HOST ?? kandidat[0]?.address ?? 'localhost';
}

// Huruf Plus Jakarta Sans dimuat dari paket npm dan ikut dibangun ke public/build,
// jadi tidak ada permintaan ke Google Fonts atau CDN lain.
export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/js/validasi.js', 'resources/js/sesi-berakhir.js', 'resources/js/tema.js', 'resources/js/sidebar-geser.js', 'resources/js/datatable.js', 'resources/js/bilah-aksi.js', 'resources/js/pratinjau-situs.js', 'resources/js/pulih-css.js', 'resources/js/teks-terpotong.js', 'resources/js/hitung-mundur.js', 'resources/js/salin.js', 'resources/js/kalender.js', 'resources/js/kalender-bulan.js', 'resources/js/isian.js', 'resources/js/gradien.js', 'resources/js/peta-lokasi.js', 'resources/css/peta.css', 'resources/js/landing.js', 'resources/js/absen-kartu.js', 'resources/css/filament/staf/theme.css'],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        host: '0.0.0.0',
        hmr: { host: alamatLan() },
        // Halaman boleh memuat aset hanya jika asalnya komputer ini, jaringan lokal, atau nama .test (Laragon).
        cors: {
            origin: /^https?:\/\/(localhost|127\.0\.0\.1|\[::1\]|10(\.\d+){3}|192\.168(\.\d+){2}|172\.(1[6-9]|2\d|3[01])(\.\d+){2}|([a-z0-9-]+\.)+test)(:\d+)?$/,
        },
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
