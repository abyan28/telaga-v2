{{--
    Grafik tumbuh kembang satu anak dengan pilihan ukuran dan rentang waktu (spec 7A.1), dipakai jendela Riwayat di
    halaman Pengukuran dan menu Rapor portal wali. Semua gabungan sudah disusun server, jadi pilihan berganti seketika.
--}}
@props(['grafik'])

@php
    use App\Enums\Rapor\IndeksAntropometri;
    use App\Support\Grafik\GrafikTumbuhKembang;
@endphp

@if ($grafik !== [])
    <div {{ $attributes }} x-data="{ ukuran: 'tb', rentang: '{{ GrafikTumbuhKembang::RENTANG_BAWAAN }}' }" data-grafik-tumbuh>
        <div style="display: flex; flex-wrap: wrap; justify-content: space-between; gap: 0.5rem;">
            <div class="grafik-pil-deret" role="group" aria-label="Ukuran">
                @foreach (IndeksAntropometri::cases() as $indeks)
                    <button type="button" class="grafik-pil" x-on:click="ukuran = '{{ $indeks->kunci() }}'" x-bind:aria-pressed="ukuran === '{{ $indeks->kunci() }}'">{{ $indeks->label() }}</button>
                @endforeach
            </div>
            <div class="grafik-pil-deret" role="group" aria-label="Rentang waktu">
                @foreach (GrafikTumbuhKembang::RENTANG as $kunci => $label)
                    <button type="button" class="grafik-pil" x-on:click="rentang = '{{ $kunci }}'" x-bind:aria-pressed="rentang === '{{ $kunci }}'">{{ $label }}</button>
                @endforeach
            </div>
        </div>

        @foreach ($grafik as $ukuran => $perRentang)
            @foreach ($perRentang as $rentang => $satu)
                <div x-show="ukuran === '{{ $ukuran }}' && rentang === '{{ $rentang }}'" @if ($ukuran !== 'tb' || (string) $rentang !== GrafikTumbuhKembang::RENTANG_BAWAAN) style="display: none" @endif>
                    <x-grafik :grafik="$satu" />
                </div>
            @endforeach
        @endforeach
    </div>
@endif
