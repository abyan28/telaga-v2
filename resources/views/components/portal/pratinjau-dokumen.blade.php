@props(['berkas', 'jenis'])
{{--
    Pratinjau satu dokumen di tab Dokumen portal wali (Task 14.26, sama polanya dengan profil murid staf, keputusan 128):
    gambar tampil sebagai gambar kecil yang diklik untuk dibesarkan, PDF sebagai kartu berikon yang dibuka di tab baru.
    Gambar dimuat malas lewat rute berkas privat, jadi baru diambil saat tab Dokumen dibuka.
--}}
@php
    $ukuran = fn (int $byte): string => $byte >= 1048576
        ? number_format($byte / 1048576, 1, ',', '.').' MB'
        : number_format(max($byte, 1) / 1024, 0, ',', '.').' KB';
@endphp
@if ($berkas === null)
    <p class="text-sm text-redup" data-dokumen-kosong>Belum ada.</p>
@elseif ($berkas['pdf'])
    <div class="flex items-center gap-3 rounded-kontrol border border-garis p-3">
        <span class="flex size-12 shrink-0 items-center justify-center rounded-kontrol bg-bahaya-muda text-bahaya">
            <x-heroicon-o-document-text class="size-6" aria-hidden="true" />
        </span>
        <div class="min-w-0 flex-1">
            <p class="truncate text-sm font-medium text-tinta">{{ $berkas['nama'] }}</p>
            <p class="text-xs text-redup">PDF · {{ $ukuran($berkas['ukuran']) }} · {{ $berkas['sumber'] }}</p>
        </div>
        <a href="{{ $berkas['url'] }}" target="_blank" rel="noopener" class="telaga-tekan inline-flex min-h-11 shrink-0 items-center text-sm font-semibold text-utama-teks underline">Buka PDF</a>
    </div>
@else
    <div x-data="{ buka: false }" class="flex items-center gap-3 rounded-kontrol border border-garis p-3">
        <button type="button" class="telaga-tekan size-20 shrink-0 overflow-hidden rounded-kontrol border border-garis bg-permukaan-2" x-on:click="buka = true" aria-label="Perbesar {{ $jenis }}">
            <img src="{{ $berkas['url'] }}" alt="Pratinjau {{ $jenis }}" loading="lazy" decoding="async" class="size-full object-cover">
        </button>
        <div class="min-w-0 flex-1">
            <p class="truncate text-sm font-medium text-tinta">{{ $berkas['nama'] }}</p>
            <p class="text-xs text-redup">Gambar · {{ $ukuran($berkas['ukuran']) }} · {{ $berkas['sumber'] }}</p>
        </div>

        <template x-teleport="body">
            <div
                x-show="buka"
                x-cloak
                x-trap.noscroll="buka"
                x-on:keydown.escape.window="buka = false"
                x-on:click.self="buka = false"
                x-transition.opacity
                class="fixed inset-0 z-[70] flex items-center justify-center bg-black/70 p-4"
                role="dialog"
                aria-modal="true"
                aria-label="{{ $jenis }}"
            >
                <div class="relative max-h-full max-w-4xl">
                    <button type="button" x-on:click="buka = false" class="absolute -top-3 -end-3 flex size-11 items-center justify-center rounded-full bg-white text-gray-900 shadow-lg" aria-label="Tutup">
                        <x-heroicon-o-x-mark class="size-5" aria-hidden="true" />
                    </button>
                    <img x-bind:src="buka ? @js($berkas['url']) : ''" alt="{{ $jenis }}" class="max-h-[85vh] max-w-full rounded-kontrol bg-white object-contain">
                </div>
            </div>
        </template>
    </div>
@endif
