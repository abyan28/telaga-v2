@props(['judul' => null, 'tema' => 'telaga'])
{{-- Kerangka halaman publik: login, aktivasi, lupa kata sandi, formulir PPDB. Situs sekolah memakai layouts.situs. --}}
<x-layouts.dasar :judul="$judul" :tema="$tema">
    <a href="#isi" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-kontrol focus:bg-permukaan focus:px-4 focus:py-3">
        Lewati ke isi halaman
    </a>

    <header class="sticky top-0 z-40 border-b border-garis bg-latar/90 backdrop-blur">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-3 px-4">
            <a href="{{ \App\Support\AlamatSitus::urlLanding() }}" class="flex min-h-11 items-center gap-2 font-semibold text-tinta">
                <x-logo />
                <span>{{ $pengaturan->namaAplikasi() }}</span>
            </a>

            <div class="flex items-center gap-1">
                <x-sakelar-mode-gelap />
                @auth
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="transisi-warna inline-flex min-h-11 items-center gap-2 rounded-kontrol px-3 text-sm font-semibold text-redup hover:bg-permukaan-2 hover:text-tinta">
                            <x-heroicon-o-arrow-right-start-on-rectangle class="size-5" aria-hidden="true" />
                            Keluar
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="transisi-warna inline-flex min-h-11 items-center rounded-kontrol bg-utama px-4 text-sm font-semibold text-di-atas-utama hover:opacity-90">
                        Masuk
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <main id="isi" class="mx-auto w-full max-w-6xl px-4 py-8 sm:py-12">
        {{ $slot }}
    </main>

    <footer class="border-t border-garis">
        <div class="mx-auto max-w-6xl px-4 py-6 text-sm text-redup">
            {{ $pengaturan->namaAplikasi() }}@if ($pengaturan->namaSekolah() !== '') · {{ $pengaturan->namaSekolah() }}@endif
        </div>
    </footer>
</x-layouts.dasar>
