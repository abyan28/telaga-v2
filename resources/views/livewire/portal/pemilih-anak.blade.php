{{--
    Chip anak aktif di bilah atas portal (Task 14.24). Ponsel: inisial dan nama depan, daftar berupa lembar dari bawah.
    PC (mulai 1024 px): ditambah kelas, daftar berupa menu kecil di bawah chip. Lembar dipindah ke <body> karena bilah
    atas memakai backdrop-blur, yang membuat posisi fixed di dalamnya ikut bilah.
--}}
<div class="relative" x-data="{ buka: false }" x-on:keydown.escape.window="buka = false">
    @if ($terpilih !== null)
        @php
            $namaDepan = \Illuminate\Support\Str::before($terpilih['nama'].' ', ' ');
            $inisial = \App\Livewire\Portal\PemilihAnak::inisial($terpilih['nama']);
        @endphp
        <button
            type="button"
            x-on:click="buka = ! buka"
            x-bind:aria-expanded="buka"
            aria-haspopup="dialog"
            aria-label="Anak aktif: {{ $terpilih['nama'] }}. Ganti anak atau buka profil"
            data-chip-anak
            class="telaga-tekan ml-1 flex h-10 max-w-44 items-center gap-1.5 rounded-full border border-utama/25 bg-utama-muda py-0 pl-1 pr-2.5 text-sm font-bold text-utama-teks hover:border-utama/50 lg:h-[2.625rem] lg:max-w-64 lg:gap-2 lg:pr-3"
        >
            <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-utama text-xs text-di-atas-utama lg:size-[2.125rem]" aria-hidden="true">{{ $inisial }}</span>
            <span class="truncate">{{ $namaDepan }}<span class="hidden font-semibold lg:inline"> · {{ $terpilih['kelas'] }}</span></span>
            <x-heroicon-m-chevron-down class="size-4 shrink-0 transition-transform duration-200" x-bind:class="buka && 'rotate-180'" aria-hidden="true" />
        </button>

        {{-- PC: menu kecil di bawah chip. --}}
        <div
            x-show="buka"
            x-cloak
            x-on:click.outside="if (window.matchMedia('(min-width: 1024px)').matches) buka = false"
            x-transition:enter="transition duration-150 ease-out"
            x-transition:enter-start="opacity-0 -translate-y-1 scale-95"
            x-transition:leave="transition duration-100 ease-in"
            x-transition:leave-end="opacity-0 -translate-y-1 scale-95"
            role="dialog"
            aria-label="Pilih anak"
            class="absolute right-0 top-full z-50 mt-2 hidden w-[22.5rem] origin-top-right rounded-kartu border border-garis bg-permukaan p-2 shadow-xl lg:block"
        >
            <p class="mx-2.5 mb-2 mt-1.5 text-xs font-bold uppercase tracking-wide text-redup">Anak Anda</p>
            @include('livewire.portal.pemilih-anak-daftar')
        </div>

        {{-- Ponsel: lembar dari bawah layar. --}}
        <template x-teleport="body">
            <div x-show="buka" x-cloak class="fixed inset-0 z-[60] flex items-end lg:hidden" role="presentation">
                <div
                    x-show="buka"
                    x-transition:enter="transition-opacity duration-200"
                    x-transition:enter-start="opacity-0"
                    x-transition:leave="transition-opacity duration-150"
                    x-transition:leave-end="opacity-0"
                    x-on:click="buka = false"
                    class="absolute inset-0 bg-black/45"
                    aria-hidden="true"
                ></div>
                <div
                    x-show="buka"
                    x-trap.noscroll="buka"
                    x-transition:enter="transition duration-250 ease-out"
                    x-transition:enter-start="translate-y-full"
                    x-transition:leave="transition duration-200 ease-in"
                    x-transition:leave-end="translate-y-full"
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="judul-pilih-anak"
                    class="relative w-full rounded-t-[1.375rem] bg-permukaan px-4 pb-[calc(1.5rem+env(safe-area-inset-bottom))] pt-3.5"
                >
                    <div class="mx-auto mb-3.5 h-1 w-10 rounded-full bg-garis" aria-hidden="true"></div>
                    <div class="flex items-center justify-between px-1">
                        <h2 id="judul-pilih-anak" class="text-lg font-extrabold text-tinta">Pilih Anak</h2>
                        <button type="button" x-on:click="buka = false" aria-label="Tutup" class="telaga-tekan -mr-2 inline-flex size-11 items-center justify-center rounded-kontrol text-redup hover:bg-permukaan-2 hover:text-tinta">
                            <x-heroicon-o-x-mark class="size-5" aria-hidden="true" />
                        </button>
                    </div>
                    <div class="mt-2">
                        @include('livewire.portal.pemilih-anak-daftar')
                    </div>
                    @if (count($daftar) > 1)
                        <p class="mx-1 mt-3 text-[0.8125rem] leading-snug text-redup">Halaman yang sedang dibuka tetap sama. Isinya berganti ke anak yang dipilih.</p>
                    @endif
                </div>
            </div>
        </template>
    @endif
</div>
