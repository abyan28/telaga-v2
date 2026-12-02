@props(['judul', 'keterangan' => null])
{{-- Tampilan kosong: daftar belum berisi apa pun. Gambar berbentuk pintu lengkung (ui-ux bagian 2). --}}
<div {{ $attributes->class('flex flex-col items-center rounded-kartu border border-dashed border-garis bg-permukaan px-6 py-10 text-center') }}>
    <span class="lengkung flex h-20 w-16 items-end justify-center bg-utama-muda pb-3 text-utama-teks" aria-hidden="true">
        <x-heroicon-o-inbox class="size-7" />
    </span>
    <p class="mt-4 font-semibold text-tinta">{{ $judul }}</p>
    @if ($keterangan)
        <p class="mt-1 max-w-xs text-sm text-redup">{{ $keterangan }}</p>
    @endif
    @if (! $slot->isEmpty())
        <div class="mt-4">{{ $slot }}</div>
    @endif
</div>
