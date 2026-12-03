@props([
    'jumlah' => 0,          {{-- jumlah notifikasi yang belum dibaca --}}
    'daftar' => [],         {{-- tiap item: judul, pesan, url, waktu, dibaca (bool) --}}
    'urlSemua' => null,     {{-- halaman daftar notifikasi --}}
    'aksiTandai' => null,   {{-- nama aksi Livewire untuk "Tandai semua dibaca" --}}
])
{{--
    Lonceng notifikasi: jumlah belum dibaca, daftar terbaru, dan tombol tandai semua dibaca.
    Komponen ini hanya tampilan. Data diambil dari tabel `notifications` di Task 1.6.
--}}
<div class="relative" x-data="{ buka: false }" x-on:keydown.escape.window="buka = false" x-on:click.outside="buka = false">
    <button
        type="button"
        x-on:click="buka = ! buka"
        x-bind:aria-expanded="buka"
        aria-haspopup="true"
        aria-label="Notifikasi{{ $jumlah > 0 ? ', '.$jumlah.' belum dibaca' : '' }}"
        class="transisi-warna relative inline-flex size-11 items-center justify-center rounded-kontrol text-tinta hover:bg-permukaan-2"
    >
        <x-heroicon-o-bell class="size-6" />
        @if ($jumlah > 0)
            <span class="angka absolute right-1 top-1 flex min-w-5 items-center justify-center rounded-full bg-aksen px-1 text-[11px] font-bold leading-5 text-latar" aria-hidden="true">
                {{ $jumlah > 9 ? '9+' : $jumlah }}
            </span>
        @endif
    </button>

    <div
        x-show="buka"
        x-cloak
        x-transition.opacity.duration.200ms
        {{-- Di layar ponsel panel menempel ke kedua tepi layar: lonceng tidak di tepi kanan, jadi panel selebar 20rem terpotong. --}}
        class="absolute right-0 z-50 mt-2 w-80 max-w-[calc(100vw-2rem)] overflow-hidden rounded-kartu border border-garis bg-permukaan shadow-xl max-sm:fixed max-sm:inset-x-4 max-sm:top-16 max-sm:w-auto max-sm:max-w-none"
    >
        <div class="flex items-center justify-between gap-2 border-b border-garis px-4 py-3">
            <h2 class="text-sm font-bold text-tinta">Notifikasi</h2>
            @if ($aksiTandai && $jumlah > 0)
                <button type="button" wire:click="{{ $aksiTandai }}" class="transisi-warna min-h-11 rounded-label px-2 text-sm font-semibold text-utama-teks hover:bg-utama-muda">
                    Tandai Semua Dibaca
                </button>
            @endif
        </div>

        @if (count($daftar) === 0)
            <p class="px-4 py-8 text-center text-sm text-redup">Belum ada notifikasi.</p>
        @else
            <ul class="max-h-80 divide-y divide-garis overflow-y-auto">
                @foreach ($daftar as $item)
                    <li>
                        {{-- Dengan `id`, notifikasi dibuka lewat aksi Livewire `buka` (ditandai dibaca, lalu ke halaman tujuan). Tanpa `id`, hanya tautan biasa. --}}
                        <a href="{{ $item['url'] ?? '#' }}" @isset($item['id']) wire:click.prevent="buka('{{ $item['id'] }}')" @endisset class="transisi-warna flex gap-3 px-4 py-3 hover:bg-permukaan-2">
                            <span @class(['mt-1.5 size-2.5 shrink-0 rounded-full', 'bg-aksen' => ! ($item['dibaca'] ?? false), 'bg-transparent' => ($item['dibaca'] ?? false)]) aria-hidden="true"></span>
                            <span class="min-w-0">
                                <span class="block text-sm font-semibold text-tinta">
                                    {{ $item['judul'] }}
                                    @unless ($item['dibaca'] ?? false)
                                        <span class="sr-only">(belum dibaca)</span>
                                    @endunless
                                </span>
                                <span class="block text-sm text-redup">{{ $item['pesan'] ?? '' }}</span>
                                @if (! empty($item['waktu']))
                                    <span class="mt-0.5 block text-xs text-redup">{{ $item['waktu'] }}</span>
                                @endif
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($urlSemua)
            <a href="{{ $urlSemua }}" class="transisi-warna block border-t border-garis px-4 py-3 text-center text-sm font-semibold text-utama-teks hover:bg-utama-muda">
                Lihat Semua Notifikasi
            </a>
        @endif
    </div>
</div>
