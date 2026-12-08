@props(['kerangka', 'judul' => null])
{{--
    Kerangka situs sekolah (ui-ux bagian 9): bilah atas, isi selebar layar, dan kaki halaman.
    Dipakai landing page dan halaman berita. $kerangka berasal dari IsiSitus::kerangka().
--}}
@php($namaSekolah = $pengaturan->namaSekolah() ?: $pengaturan->namaAplikasi())
<x-layouts.dasar :judul="$judul" tema="sekolah">
    <a href="#isi" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-kontrol focus:bg-permukaan focus:px-4 focus:py-3">
        Lewati ke isi halaman
    </a>

    <header class="border-b border-garis bg-latar">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center gap-x-6 gap-y-1 px-6 py-3">
            <a href="{{ route('beranda') }}" class="flex min-h-11 min-w-0 flex-1 items-center gap-2.5 font-extrabold text-tinta md:flex-none">
                <x-logo class="size-9" />
                <span class="truncate">{{ $namaSekolah }}</span>
            </a>

            <nav aria-label="Bagian halaman" class="order-last flex w-full flex-wrap md:order-none md:w-auto md:flex-1">
                @foreach ($kerangka['menu'] as $bagian => $label)
                    <a href="{{ request()->routeIs('beranda') ? '' : route('beranda') }}#{{ $bagian }}" class="transisi-warna inline-flex min-h-11 items-center rounded-kontrol px-2.5 text-sm font-semibold text-tinta hover:bg-permukaan-2 hover:text-utama-teks">{{ $label }}</a>
                @endforeach
            </nav>

            <div class="flex items-center gap-2">
                <x-sakelar-mode-gelap bentuk="geser" />
                <a
                    href="{{ auth()->check() ? \App\Http\SesiAkun::halamanAwal(auth()->user()) : route('login') }}"
                    class="transisi-warna inline-flex min-h-11 items-center rounded-kontrol border-2 border-utama px-4 text-sm font-bold text-utama-teks hover:bg-utama-muda"
                >
                    {{ auth()->check() ? 'Buka '.$pengaturan->namaAplikasi() : 'Masuk' }}
                </a>
            </div>
        </div>
    </header>

    <main id="isi">
        {{ $slot }}
    </main>

    <footer class="border-t border-garis">
        <div class="mx-auto flex max-w-6xl flex-wrap justify-between gap-x-6 gap-y-2 px-6 py-7 text-sm text-redup">
            <span>{{ collect([$namaSekolah, $kerangka['yayasan']])->filter()->implode(', ') }}@if ($kerangka['npsn']) · NPSN {{ $kerangka['npsn'] }}@endif</span>
            <span>Sistem informasi sekolah: {{ $pengaturan->namaAplikasi() }}</span>
        </div>
    </footer>
</x-layouts.dasar>
