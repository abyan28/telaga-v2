{{--
    Kepala kartu halaman masuk dan sejenisnya (ui-ux bagian 5): logo yang menaut ke halaman depan sekolah,
    sapaan, dan kepanjangan nama aplikasi dalam teks kecil. Judul halaman ditulis di bawahnya oleh tiap halaman.
--}}
<div {{ $attributes->class('mb-6 flex flex-col items-center gap-2 text-center') }}>
    <a href="{{ \App\Support\AlamatSitus::urlLanding() }}" class="inline-flex rounded-kontrol focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-utama-teks" aria-label="Ke halaman depan {{ $pengaturan->namaSekolah() ?: $pengaturan->namaAplikasi() }}">
        <x-logo class="size-16" />
    </a>
    <p class="text-lg font-bold leading-snug text-tinta">Selamat Datang di {{ trim($pengaturan->namaAplikasi().' '.$pengaturan->namaSekolah()) }}</p>
    @if ($pengaturan->kepanjanganAplikasi() !== '')
        <p class="text-xs text-redup">{{ $pengaturan->kepanjanganAplikasi() }}</p>
    @endif
</div>
