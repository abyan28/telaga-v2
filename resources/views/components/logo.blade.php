{{-- Logo sekolah dari Pengaturan. Jika belum diunggah, memakai logo RA Al Kautsar bawaan (sementara, sampai logo sistem selesai dibuat). --}}
@php($url = $pengaturan->urlLogo() ?: asset('images/logo-ra.png'))
<img src="{{ $url }}" width="64" height="64" alt="Logo {{ $pengaturan->namaSekolah() ?: $pengaturan->namaAplikasi() }}" {{ $attributes->class('size-8 shrink-0 object-contain') }}>
