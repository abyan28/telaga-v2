{{-- Pola motif pintu lengkung dan bintang dari logo, dipakai sebagai pembatas antarbagian. Hanya hiasan. --}}
{{-- Id pola dibuat unik karena pembatas dipakai lebih dari sekali di satu halaman. --}}
@php($id = 'pola-motif-'.\Illuminate\Support\Str::random(6))
<div {{ $attributes->class('text-aksen') }} aria-hidden="true">
    <svg class="block h-6 w-full">
        <defs>
            <pattern id="{{ $id }}" width="48" height="24" patternUnits="userSpaceOnUse">
                <path d="M6 22v-7a6 6 0 0 1 12 0v7" fill="none" stroke="currentColor" stroke-width="1.5" />
                <path d="M36 6l1.4 3 3.3.4-2.4 2.3.6 3.3L36 13.4l-2.9 1.6.6-3.3-2.4-2.3 3.3-.4z" fill="currentColor" />
            </pattern>
        </defs>
        <rect width="100%" height="100%" fill="url(#{{ $id }})" />
    </svg>
</div>
