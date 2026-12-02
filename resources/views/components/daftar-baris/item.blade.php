@props(['judul', 'keterangan' => null, 'href' => null])
{{-- Satu baris: judul dan keterangan di kiri, isi slot (misalnya nominal atau label status) di kanan. --}}
@php
    $tag = $href ? 'a' : 'div';
@endphp
<li>
    <{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->class(['flex min-h-14 items-center justify-between gap-3 px-4 py-3', 'transisi-warna hover:bg-permukaan-2' => $href]) }}>
        <div class="min-w-0">
            <p class="truncate font-medium text-tinta">{{ $judul }}</p>
            @if ($keterangan)
                <p class="truncate text-sm text-redup">{{ $keterangan }}</p>
            @endif
        </div>
        <div class="angka shrink-0 text-right text-sm font-semibold text-tinta">{{ $slot }}</div>
    </{{ $tag }}>
</li>
