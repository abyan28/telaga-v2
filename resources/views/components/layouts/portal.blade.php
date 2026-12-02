@props(['judul' => null])
{{-- Kerangka portal wali: bilah atas, isi, dan navigasi bawah dengan lima menu (ui-ux bagian 6). --}}
@php
    $menu = [
        ['nama' => 'Beranda', 'rute' => 'portal.beranda', 'pola' => 'portal.beranda', 'ikon' => 'home'],
        ['nama' => 'Tagihan', 'rute' => 'portal.tagihan', 'pola' => 'portal.tagihan', 'ikon' => 'banknotes'],
        ['nama' => 'Absensi', 'rute' => 'portal.absensi', 'pola' => 'portal.absensi', 'ikon' => 'calendar-days'],
        ['nama' => 'Rapor', 'rute' => 'portal.rapor', 'pola' => 'portal.rapor', 'ikon' => 'document-text'],
        ['nama' => 'Akun', 'rute' => 'portal.akun', 'pola' => 'portal.akun', 'ikon' => 'user-circle'],
    ];
@endphp
<x-layouts.dasar :judul="$judul">
    <a href="#isi" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-kontrol focus:bg-permukaan focus:px-4 focus:py-3">
        Lewati ke isi halaman
    </a>

    <header class="sticky top-0 z-40 border-b border-garis bg-latar/90 backdrop-blur">
        <div class="mx-auto flex h-14 max-w-2xl items-center justify-between gap-3 px-4">
            <a href="{{ route('portal.beranda') }}" class="flex min-h-11 items-center gap-2 font-semibold text-tinta">
                <x-logo />
                <span>{{ config('app.name') }}</span>
            </a>

            <div class="flex items-center gap-1">
                {{ $aksi ?? '' }}
                <x-sakelar-mode-gelap />
            </div>
        </div>
    </header>

    <main id="isi" class="mx-auto w-full max-w-2xl px-4 pb-28 pt-6">
        @if ($judul)
            <h1 class="mb-4 text-xl font-bold text-tinta">{{ $judul }}</h1>
        @endif

        {{ $slot }}
    </main>

    <x-navigasi-bawah :menu="$menu" />
</x-layouts.dasar>
