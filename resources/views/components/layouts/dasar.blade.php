@props(['judul' => null, 'tema' => 'telaga', 'deskripsi' => null, 'gambar' => null, 'modeSistem' => false])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <x-ikon-situs />
    @if ($deskripsi)
        {{-- Deskripsi dan kartu pratinjau tautan (Open Graph) untuk halaman publik. --}}
        <meta name="description" content="{{ $deskripsi }}">
        <meta property="og:type" content="website">
        <meta property="og:locale" content="id_ID">
        <meta property="og:site_name" content="{{ $pengaturan->namaSekolah() ?: $pengaturan->namaAplikasi() }}">
        <meta property="og:title" content="{{ $judul ?: ($pengaturan->namaSekolah() ?: $pengaturan->namaAplikasi()) }}">
        <meta property="og:description" content="{{ $deskripsi }}">
        <meta property="og:url" content="{{ url()->current() }}">
        @if ($gambar)
            <meta property="og:image" content="{{ $gambar }}">
        @endif
    @endif
    <title>{{ $tema === 'sekolah' ? ($judul ? $judul.' · ' : '').$pengaturan->namaAplikasi() : $pengaturan->judulTab($judul) }}</title>

    @if ($modeSistem)
        {{-- Halaman masuk tanpa sakelar: mode selalu mengikuti pengaturan perangkat, dan berganti saat pengaturan itu berganti. --}}
        <script>
            (() => {
                const sistem = window.matchMedia('(prefers-color-scheme: dark)');
                const terapkan = () => document.documentElement.classList.toggle('dark', sistem.matches);
                terapkan();
                sistem.addEventListener('change', () => {
                    terapkan();
                    window.dispatchEvent(new CustomEvent('theme-changed', { detail: sistem.matches ? 'dark' : 'light' }));
                });
            })();
        </script>
    @else
        {{-- Mode gelap dipasang sebelum halaman tampil agar tidak berkedip. Kunci `filament:theme:mode` sama dengan Filament. --}}
        <script>
            (() => {
                const pilihan = localStorage.getItem('filament:theme:mode') ?? 'system';
                const gelap = pilihan === 'dark' || (pilihan === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
                document.documentElement.classList.toggle('dark', gelap);
            })();
        </script>
    @endif

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body data-tema="{{ $tema }}" {{ $attributes->class('antialiased') }}>
    {{ $slot }}

    <x-toast />

    @livewireScripts
</body>
</html>
