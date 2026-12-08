@props([
    'foto' => [],   {{-- tiap item: url (boleh kosong) dan keterangan --}}
])
{{--
    Galeri polaroid yang bergeser terus (ui-ux bagian 5). Berhenti saat disentuh, saat kursor di atasnya, dan saat ada
    yang mendapat fokus papan ketik. Tanpa tombol Jeda (keputusan pemilik projek, 2026-12-08). Salinan foto untuk efek
    berulang disembunyikan dari pembaca layar. Jika "kurangi gerakan" aktif, galeri menjadi deretan yang dapat digeser.
--}}
@if (count($foto) > 0)
    @php
        // Foto yang sedikit diulang sampai satu putaran cukup lebar untuk layar, agar jalurnya tidak bercelah.
        $putaran = max(1, (int) ceil(8 / count($foto)));
        $satuPutaran = array_merge(...array_fill(0, $putaran, array_values($foto)));
    @endphp
    <div
        {{ $attributes->class('rel') }}
        role="region"
        aria-label="Galeri kegiatan"
        x-data="{ sentuh: false, waktu: null }"
        x-bind:data-jeda="sentuh"
        x-on:touchstart.passive="sentuh = true; clearTimeout(waktu)"
        x-on:touchend.passive="waktu = setTimeout(() => sentuh = false, 3000)"
    >
        <ul class="rel-jalan" style="animation-duration: {{ count($satuPutaran) * 6 }}s">
            @foreach ([false, true] as $separuh)
                @foreach ($satuPutaran as $i => $item)
                    {{-- Hanya foto asli pertama yang dibaca pembaca layar dan tampil saat gerakan dikurangi. --}}
                    <li @if ($separuh || $i >= count($foto)) class="galeri-salinan" aria-hidden="true" inert @endif>
                        {{-- Bingkai polaroid tetap putih pada mode gelap, seperti foto cetak. --}}
                        <figure class="polaroid">
                            @if (! empty($item['url']))
                                <img src="{{ $item['url'] }}" alt="{{ $item['keterangan'] ?? '' }}" loading="lazy">
                            @else
                                <div class="kosong"></div>
                            @endif
                            <figcaption>{{ $item['keterangan'] ?? '' }}</figcaption>
                        </figure>
                    </li>
                @endforeach
            @endforeach
        </ul>
    </div>
@endif
