@props(['judul' => null])
{{-- Kerangka halaman masuk dan sejenisnya (Masuk, Lupa Kata Sandi, Kata Sandi Baru, Aktivasi, Konfirmasi Email, Daftar PPDB): layar penuh berlatar gradien WebGL (ui-ux bagian 5). Kepala kartunya `<x-masuk.kepala />`; mode mengikuti pengaturan perangkat. --}}
<x-layouts.dasar :judul="$judul" :mode-sistem="true">
    <a href="#isi" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-kontrol focus:bg-permukaan focus:px-4 focus:py-3">
        Lewati ke isi halaman
    </a>

    <div class="latar-masuk">
        <canvas data-gradien aria-hidden="true"></canvas>

        <main id="isi" class="w-full">
            {{ $slot }}
        </main>
    </div>

    @vite('resources/js/gradien.js')
</x-layouts.dasar>
