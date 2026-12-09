@props(['judul' => null])
{{-- Kerangka halaman masuk dan sejenisnya (Masuk, Lupa Kata Sandi, Kata Sandi Baru, Aktivasi, Konfirmasi Email): layar penuh berlatar gradien WebGL (ui-ux bagian 5). --}}
<x-layouts.dasar :judul="$judul">
    <a href="#isi" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-kontrol focus:bg-permukaan focus:px-4 focus:py-3">
        Lewati ke isi halaman
    </a>

    <div class="latar-masuk">
        <canvas data-gradien aria-hidden="true"></canvas>

        <header class="contents">
            <a href="{{ url('/') }}" class="absolute left-4 top-4 flex min-h-11 items-center gap-2 font-semibold text-tinta">
                <x-logo />
                <span>{{ $pengaturan->namaAplikasi() }}</span>
            </a>
    
            <div class="absolute right-4 top-4">
                <x-sakelar-mode-gelap />
            </div>
        </header>

        <main id="isi" class="w-full">
            {{ $slot }}
        </main>
    </div>

    @vite('resources/js/gradien.js')
</x-layouts.dasar>
