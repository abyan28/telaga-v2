{{-- Logo sekolah dari Pengaturan, atau tanda bawaan (pintu lengkung dan bintang) jika belum diunggah. --}}
@if ($url = $pengaturan->urlLogo())
    <img src="{{ $url }}" alt="Logo {{ $pengaturan->namaSekolah() ?: $pengaturan->namaAplikasi() }}" {{ $attributes->class('size-8 shrink-0 object-contain') }}>
@else
    <svg viewBox="0 0 32 32" aria-hidden="true" {{ $attributes->class('size-8 shrink-0') }}>
        <path d="M5 29V15a11 11 0 0 1 22 0v14z" fill="var(--c-utama)" />
        <path d="M16 11l1.6 3.4 3.7.5-2.7 2.6.7 3.7L16 19.4l-3.3 1.8.7-3.7-2.7-2.6 3.7-.5z" fill="var(--c-di-atas-utama)" />
    </svg>
@endif
