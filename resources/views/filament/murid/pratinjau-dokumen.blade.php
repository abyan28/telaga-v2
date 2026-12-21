{{--
    Pratinjau satu dokumen di tab Dokumen profil murid (Task 14.20). Gambar tampil sebagai gambar kecil yang diklik
    untuk dibesarkan di jendela; PDF tampil sebagai kartu berikon dengan ukurannya dan dibuka di tab baru (tanpa gambar
    kecil halaman PDF, karena butuh Imagick atau Ghostscript di server). Gambar dimuat malas lewat rute berkas privat,
    jadi baru diambil peramban saat tab Dokumen dibuka.
--}}
@php
    $ukuran = fn (int $byte): string => $byte >= 1048576
        ? number_format($byte / 1048576, 1, ',', '.').' MB'
        : number_format(max($byte, 1) / 1024, 0, ',', '.').' KB';
@endphp
@if ($berkas === null)
    <p class="text-sm text-gray-500 dark:text-gray-400">Belum ada.</p>
@elseif ($berkas['pdf'])
    <div class="flex items-center gap-3 rounded-lg border border-gray-200 p-3 dark:border-white/10">
        <span class="flex size-12 shrink-0 items-center justify-center rounded-lg bg-danger-50 text-danger-700 dark:bg-danger-500/15 dark:text-danger-300">
            <x-filament::icon icon="lucide-file-text" class="size-6" />
        </span>
        <div class="min-w-0 flex-1">
            <p class="truncate text-sm font-medium">{{ $berkas['nama'] }}</p>
            <p class="text-xs text-gray-600 dark:text-gray-400">PDF · {{ $ukuran($berkas['ukuran']) }} · {{ $berkas['sumber'] }}</p>
        </div>
        <a href="{{ $berkas['url'] }}" target="_blank" rel="noopener" class="shrink-0 text-sm font-medium text-primary-700 underline dark:text-primary-300">Buka PDF</a>
    </div>
@else
    <div x-data="{ buka: false }" class="flex items-center gap-3 rounded-lg border border-gray-200 p-3 dark:border-white/10">
        <button
            type="button"
            class="size-20 shrink-0 overflow-hidden rounded-lg border border-gray-200 bg-gray-50 dark:border-white/10 dark:bg-white/5"
            x-on:click="buka = true"
            aria-label="Perbesar {{ $jenis }}"
        >
            <img src="{{ $berkas['url'] }}" alt="Pratinjau {{ $jenis }}" loading="lazy" decoding="async" class="size-full object-cover">
        </button>
        <div class="min-w-0 flex-1">
            <p class="truncate text-sm font-medium">{{ $berkas['nama'] }}</p>
            <p class="text-xs text-gray-600 dark:text-gray-400">Gambar · {{ $ukuran($berkas['ukuran']) }} · {{ $berkas['sumber'] }}</p>
        </div>

        <template x-teleport="body">
            <div
                x-show="buka"
                x-cloak
                x-trap.noscroll="buka"
                x-on:keydown.escape.window="buka = false"
                x-on:click.self="buka = false"
                x-transition.opacity
                class="fixed inset-0 z-[60] flex items-center justify-center bg-black/70 p-4"
                role="dialog"
                aria-modal="true"
                aria-label="{{ $jenis }}"
            >
                <div class="relative max-h-full max-w-4xl">
                    <button type="button" x-on:click="buka = false" class="absolute -top-3 -end-3 flex size-9 items-center justify-center rounded-full bg-white text-gray-900 shadow-lg" aria-label="Tutup">
                        <x-filament::icon icon="lucide-x" class="size-5" />
                    </button>
                    <img x-bind:src="buka ? @js($berkas['url']) : ''" alt="{{ $jenis }}" class="max-h-[85vh] max-w-full rounded-lg bg-white object-contain">
                </div>
            </div>
        </template>
    </div>
@endif
