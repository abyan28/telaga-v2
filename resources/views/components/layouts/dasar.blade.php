@props(['judul' => null, 'tema' => 'telaga'])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <x-ikon-situs />
    <title>{{ $judul ? $judul.' · ' : '' }}{{ $pengaturan->namaAplikasi() }}</title>

    {{-- Mode gelap dipasang sebelum halaman tampil agar tidak berkedip. Kunci `filament:theme:mode` sama dengan Filament. --}}
    <script>
        (() => {
            const pilihan = localStorage.getItem('filament:theme:mode') ?? 'system';
            const gelap = pilihan === 'dark' || (pilihan === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
            document.documentElement.classList.toggle('dark', gelap);
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body data-tema="{{ $tema }}" {{ $attributes->class('antialiased') }}>
    {{ $slot }}

    <x-toast />

    @livewireScripts
</body>
</html>
