@props([
    'kalimat' => 'Tempat anak {kata} dengan gembira',   {{-- {kata} diganti kata yang berganti --}}
    'kata' => ['belajar', 'bermain', 'mengaji', 'bertumbuh'],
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
            kata: @js($kata),
            ke: 0,
            tampil: true,
            init() {
                if (this.kata.length < 2 || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                setInterval(() => {
                    this.tampil = false;
                    setTimeout(() => { this.ke = (this.ke + 1) % this.kata.length; this.tampil = true; }, 200);
                }, 2800);
            },
        }"
    >
        <span class="sr-only">{{ $untukPembaca }}</span>
        <span aria-hidden="true">
            {{ $awal }}<span
                class="inline-block text-utama-teks transition-all duration-200"
                x-bind:class="tampil ? 'translate-y-0 opacity-100' : '-translate-y-1 opacity-0'"
                x-text="kata[ke]"
            >{{ $kata[0] }}</span>{{ $akhir }}
        </span>
    </h1>
@endif
