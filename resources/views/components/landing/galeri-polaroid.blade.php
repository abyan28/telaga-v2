@props([
    'foto' => [],   {{-- tiap item: url (boleh kosong) dan keterangan --}}
])
{{--
    Galeri polaroid yang bergeser terus (ui-ux bagian 5). Berhenti saat disentuh, saat kursor di atasnya,
    saat ada yang mendapat fokus papan ketik, dan lewat tombol Jeda. Salinan foto untuk efek berulang
    disembunyikan dari pembaca layar. Jika "kurangi gerakan" aktif, galeri menjadi deretan yang dapat digeser.
--}}
@if (count($foto) > 0)
    @php
        // Foto yang sedikit diulang sampai satu putaran cukup lebar untuk layar, agar jalurnya tidak bercelah.
        $putaran = max(1, (int) ceil(8 / count($foto)));
        $satuPutaran = array_merge(...array_fill(0, $putaran, array_values($foto)));
    @endphp
    <section
        {{ $attributes->class('galeri') }}
        aria-label="Galeri kegiatan"
        x-data="{ jeda: false, sentuh: false, waktu: null }"
        x-bind:data-jeda="jeda || sentuh"
        x-on:touchstart.passive="sentuh = true; clearTimeout(waktu)"
        x-on:touchend.passive="waktu = setTimeout(() => sentuh = false, 3000)"
    >
        <div class="mb-3 flex justify-end">
            <button
                type="button"
                x-on:click="jeda = ! jeda"
                x-bind:aria-pressed="jeda"
                class="galeri-tombol transisi-warna inline-flex min-h-11 items-center gap-2 rounded-kontrol border border-garis bg-permukaan px-4 text-sm font-semibold text-tinta hover:bg-permukaan-2"
            >
                <x-heroicon-o-pause class="size-4" x-show="! jeda" />
                <x-heroicon-o-play class="size-4" x-show="jeda" x-cloak />
                <span x-text="jeda ? 'Putar galeri' : 'Jeda galeri'">Jeda galeri</span>
            </button>
        </div>

        <div class="galeri-jendela overflow-hidden py-6">
            <ul class="galeri-jalur flex w-max gap-6 px-3" style="animation-duration: {{ count($satuPutaran) * 6 }}s">
                @foreach ([false, true] as $separuh)
                    @foreach ($satuPutaran as $i => $item)
                        <li
                            {{-- Hanya foto asli pertama yang dibaca pembaca layar dan tampil saat gerakan dikurangi. --}}
                            @if ($separuh || $i >= count($foto)) class="galeri-salinan" aria-hidden="true" inert @endif
                            style="--miring: {{ ($i % 2 === 0 ? -1 : 1) * (2 + ($i % 3)) }}deg"
                        >
                            {{-- Bingkai polaroid tetap putih pada mode gelap, seperti foto cetak. --}}
                            <figure class="w-56 rotate-[var(--miring)] rounded-label bg-white p-3 pb-4 shadow-lg ring-1 ring-black/10">
                                @if (! empty($item['url']))
                                    <img src="{{ $item['url'] }}" alt="{{ $item['keterangan'] ?? '' }}" loading="lazy" class="aspect-square w-full rounded-[4px] object-cover">
                                @else
                                    <div class="aspect-square w-full rounded-[4px] bg-utama-muda"></div>
                                @endif
                                <figcaption class="mt-3 truncate text-center text-sm font-semibold text-[#1f2a24]">{{ $item['keterangan'] ?? '' }}</figcaption>
                            </figure>
                        </li>
                    @endforeach
                @endforeach
            </ul>
        </div>
    </section>
@endif
