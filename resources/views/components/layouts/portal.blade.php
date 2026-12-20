@props(['judul' => null])
{{--
    Kerangka portal wali: bilah atas, isi, dan navigasi bawah (ui-ux bagian 6). Wali melihat enam menu. Calon wali (akun
    tanpa anak berstatus Aktif) hanya melihat Beranda, PPDB, dan Akun. Penanda angka dihitung PenandaMenu (Task 12.15).
--}}
@php
    $akunPortal = auth()->user();
    $penanda = $akunPortal === null ? [] : app(\App\Support\Portal\PenandaMenu::class)->untuk($akunPortal);
    $calonWali = $akunPortal?->adalahCalonWali() !== false;
    $menu = array_values(array_filter([
        ['nama' => 'Beranda', 'rute' => 'portal.beranda', 'pola' => 'portal.beranda', 'ikon' => 'home'],
        $calonWali ? null : ['nama' => 'Tagihan', 'rute' => 'portal.tagihan', 'pola' => 'portal.tagihan*', 'ikon' => 'banknotes'],
        $calonWali ? null : ['nama' => 'Absensi', 'rute' => 'portal.absensi', 'pola' => 'portal.absensi*', 'ikon' => 'calendar-days'],
        $calonWali ? null : ['nama' => 'Rapor', 'rute' => 'portal.rapor', 'pola' => 'portal.rapor', 'ikon' => 'document-text'],
        ['nama' => 'PPDB', 'rute' => 'portal.pendaftaran', 'pola' => 'portal.pendaftaran*', 'ikon' => 'clipboard-document-list'],
        ['nama' => 'Akun', 'rute' => 'portal.akun', 'pola' => 'portal.akun', 'ikon' => 'user-circle'],
    ]));
@endphp
<x-layouts.dasar :judul="$judul" class="flex min-h-dvh flex-col">
    <a href="#isi" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-kontrol focus:bg-permukaan focus:px-4 focus:py-3">
        Lewati ke isi halaman
    </a>

    <header class="sticky top-0 z-40 border-b border-garis bg-latar/90 backdrop-blur">
        <div class="mx-auto flex h-14 max-w-2xl items-center justify-between gap-3 px-4">
            <a href="{{ route('portal.beranda') }}" class="flex min-h-11 items-center gap-2 font-semibold text-tinta">
                <x-logo />
                <span>{{ $pengaturan->namaAplikasi() }}</span>
            </a>

            <div class="flex items-center gap-1">
                {{ $aksi ?? '' }}
                <livewire:sistem.lonceng-notifikasi :url-semua="route('portal.notifikasi')" />
                @if (auth()->user()?->punyaPeranStaf())
                    <a href="{{ url('/staf') }}" class="transisi-warna inline-flex min-h-11 items-center rounded-kontrol px-3 text-sm font-semibold text-utama-teks hover:bg-utama-muda">Panel staf</a>
                @endif
                <x-sakelar-mode-gelap />
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" aria-label="Keluar" title="Keluar" class="transisi-warna inline-flex size-11 items-center justify-center rounded-kontrol text-redup hover:bg-permukaan-2 hover:text-tinta">
                        <x-heroicon-o-arrow-right-start-on-rectangle class="size-5" />
                    </button>
                </form>
            </div>
        </div>
    </header>

    <main id="isi" class="mx-auto flex w-full max-w-2xl flex-1 flex-col px-4 pb-[calc(4rem+env(safe-area-inset-bottom))] pt-6">
        @if ($judul)
            <h1 class="mb-4 text-xl font-bold text-tinta">{{ $judul }}</h1>
        @endif

        <div class="flex-1">
            {{ $slot }}
        </div>

        <x-footer-sistem class="mt-10" />
    </main>

    <x-navigasi-bawah :menu="$menu" :penanda="$penanda" />
</x-layouts.dasar>
