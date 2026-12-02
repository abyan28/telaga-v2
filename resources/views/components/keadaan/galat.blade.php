@props(['judul' => 'Terjadi masalah', 'keterangan' => 'Halaman ini belum dapat ditampilkan. Coba muat ulang beberapa saat lagi.'])
{{-- Tampilan galat. Slot diisi tombol, misalnya "Coba lagi". --}}
<div role="alert" {{ $attributes->class('flex flex-col items-center rounded-kartu border border-garis bg-bahaya-muda px-6 py-10 text-center') }}>
    <x-heroicon-o-exclamation-triangle class="size-9 text-bahaya" aria-hidden="true" />
    <p class="mt-3 font-semibold text-tinta">{{ $judul }}</p>
    <p class="mt-1 max-w-xs text-sm text-redup">{{ $keterangan }}</p>
    @if (! $slot->isEmpty())
        <div class="mt-4">{{ $slot }}</div>
    @endif
</div>
