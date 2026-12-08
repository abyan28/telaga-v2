@props([
    'kalimat' => 'Tempat anak {kata} dengan gembira',   {{-- {kata} diganti kata yang berganti --}}
    'kata' => ['belajar', 'bermain', 'mengaji', 'bertumbuh'],
    'kelasKata' => 'text-utama-teks',
])
{{--
    Judul dengan kata yang berganti. Pembaca layar membaca satu kalimat tetap yang memuat semua kata,
    bukan kata yang berubah-ubah. Jika "kurangi gerakan" aktif, kata pertama saja yang tampil.
--}}
@php
    $kata = array_values(array_filter($kata));
    [$awal, $akhir] = array_pad(explode('{kata}', $kalimat, 2), 2, '');
    $untukPembaca = $awal.implode(', ', $kata).$akhir;
@endphp
@if (count($kata) === 0)
    {{-- Judul tanpa {kata} ditampilkan apa adanya. --}}
    <h1 {{ $attributes }}>{{ str_replace('{kata}', '', $kalimat) }}</h1>
@else
    <h1
        {{ $attributes }}
        x-data="{
            banyak: {{ count($kata) }},
            ke: 0,
            init() {
                if (this.banyak < 2 || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                setInterval(() => this.ke = (this.ke + 1) % this.banyak, 2800);
            },
        }"
    >
        <span class="sr-only">{{ $untukPembaca }}</span>
        <span aria-hidden="true">
            {{-- Semua kata ditumpuk di satu petak selebar kata terpanjang, supaya baris judul tidak melompat saat berganti. Kalimat sesudahnya pindah baris agar celahnya tidak terlihat. --}}
            {{ $awal }}<span class="ganti-petak inline-grid align-bottom">
                @foreach ($kata as $i => $satu)
                    <span
                        class="kata-ganti col-start-1 row-start-1 {{ $kelasKata }}"
                        data-aktif="{{ $i === 0 ? 'true' : 'false' }}"
                        x-bind:data-aktif="(ke === {{ $i }}).toString()"
                    >{{ $satu }}</span>
                @endforeach
            </span>@if (str_starts_with($akhir, ' '))<br>{{ ltrim($akhir) }}@else{{ $akhir }}@endif

        </span>
    </h1>
@endif
