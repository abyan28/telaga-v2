@props([
    'id',
    'nama' => null,            {{-- name isian untuk formulir biasa tanpa Livewire --}}
    'statePath' => null,       {{-- jalur nilai di komponen Livewire; kosong untuk formulir biasa --}}
    'live' => false,           {{-- kirim ke server setiap tanggal berubah --}}
    'nilai' => null,           {{-- nilai awal (hanya tanpa statePath) --}}
    'min' => null,             {{-- batas paling awal, yyyy-mm-dd --}}
    'max' => null,             {{-- batas paling akhir, yyyy-mm-dd --}}
    'tidakSebelum' => null,    {{-- jalur nilai isian tanggal mulai; hari sebelum tanggal itu diredam --}}
    'nonaktif' => [],          {{-- tanggal (yyyy-mm-dd) yang tidak dapat dipilih --}}
    'wajib' => false,
    'bacaSaja' => false,
    'mati' => false,
    'fokusOtomatis' => false,
    'deskripsi' => null,       {{-- id elemen penjelas untuk aria-describedby --}}
    'tidakSah' => false,       {{-- ada galat dari server --}}
    'placeholder' => 'dd/mm/yyyy',
])
{{--
    Kalender Telaga (Task 14.3): isian tanggal yang dapat diketik dd/mm/yyyy atau dipilih dari kalender.
    Satu tampilan untuk panel staf (App\Filament\Forms\DatePicker), portal wali, dan formulir PPDB (x-isian jenis="date").
    Perilakunya ada di resources/js/kalender.js dan gayanya di resources/css/telaga/kalender.css.
--}}
@php
    $nilaiAlpine = $statePath === null
        ? \Illuminate\Support\Js::from((string) $nilai)
        : '$wire.$entangle('.\Illuminate\Support\Js::from($statePath).')'.($live ? '.live' : '');
    $opsi = '{ state: '.$nilaiAlpine
        .', jalur: '.\Illuminate\Support\Js::from($statePath)
        .', min: '.\Illuminate\Support\Js::from($min)
        .', max: '.\Illuminate\Support\Js::from($max)
        .', tidakSebelum: '.\Illuminate\Support\Js::from($tidakSebelum)
        .', nonaktif: '.\Illuminate\Support\Js::from(array_values($nonaktif))
        .', wajib: '.\Illuminate\Support\Js::from((bool) $wajib)
        .', bacaSaja: '.\Illuminate\Support\Js::from((bool) ($bacaSaja || $mati))
        .' }';
    // Kunci berubah bila batas berubah, supaya Livewire memasang ulang kalender dengan batas yang baru.
    $kunci = substr(md5(serialize([$min, $max, $nonaktif, $tidakSebelum, $wajib, $bacaSaja, $mati])), 0, 12);
@endphp
<div
    class="telaga-kal"
    x-bind:class="{ 'telaga-kal-ada-pesan': disentuh && pesan !== '', 'telaga-kal-lembar-buka': buka && lembar }"
    x-data="kalenderTelaga({{ $opsi }})"
    wire:ignore
    wire:key="kalender-{{ $id }}-{{ $kunci }}"
    x-on:kalender-berubah.window="saatKalenderLain($event.detail)"
    x-on:focusout="saatFokusKeluar($event)"
    x-on:click.outside="tutup()"
    x-on:keydown.escape="if (buka) { $event.stopPropagation(); tutup(true) }"
>
    <input
        type="text"
        id="{{ $id }}"
        x-ref="teks"
        x-bind:value="teks"
        x-on:input="saatDiketik($event)"
        x-on:blur="saatKeluar()"
        x-on:keydown="saatTombol($event)"
        x-on:periksa-ulang="periksa()"
        x-on:invalid="disentuh = true"
        x-bind:aria-expanded="buka ? 'true' : 'false'"
        x-bind:aria-invalid="pesan !== '' && disentuh ? 'true' : null"
        role="combobox"
        aria-haspopup="dialog"
        aria-controls="{{ $id }}-kalender"
        autocomplete="off"
        inputmode="numeric"
        maxlength="10"
        placeholder="{{ $placeholder }}"
        class="fi-input telaga-kal-teks {{ $tidakSah ? 'telaga-kal-tidak-sah' : '' }}"
        @required($wajib)
        @disabled($mati)
        @readonly($bacaSaja)
        @if ($fokusOtomatis) autofocus @endif
        @if ($deskripsi) aria-describedby="{{ $deskripsi }}" @endif
    >

    @if ($nama && $statePath === null)
        {{-- Formulir biasa tanpa Livewire mengirim nilai ISO, bukan teks dd/mm/yyyy. --}}
        <input type="hidden" name="{{ $nama }}" x-bind:value="state">
    @endif

    <button
        type="button"
        class="telaga-kal-ikon"
        aria-label="Buka kalender"
        x-on:click="$el.focus(); gantiPanel()"
        @disabled($mati || $bacaSaja)
    >
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
    </button>

    {{-- Lapisan: klik di dalamnya tidak sampai ke dialog Filament di bawahnya, sehingga dialog tidak menutup. --}}
    <div class="telaga-kal-lapisan" x-ref="lapisan" x-on:click.stop x-on:mousedown.stop x-on:keydown.escape.stop="tutup(true)">
    <div class="telaga-kal-latar" x-show="buka && lembar" x-cloak x-on:click="tutup()"></div>

    <div
        x-ref="panel"
        id="{{ $id }}-kalender"
        role="dialog"
        aria-label="Pilih tanggal"
        class="telaga-kal-panel"
        x-bind:class="{ 'telaga-kal-lembar': lembar, 'telaga-kal-ke-atas': keAtas }"
        x-show="buka"
        x-cloak
    >
        <div class="telaga-kal-kepala">
            <select class="telaga-kal-pilih" aria-label="Bulan" x-model.number="bulan">
                <template x-for="(nama, i) in namaBulan" :key="i">
                    <option :value="i + 1" x-text="nama" :selected="bulan === i + 1"></option>
                </template>
            </select>
            <select class="telaga-kal-pilih telaga-kal-pilih-tahun" aria-label="Tahun" x-model.number="tahun">
                <template x-for="t in daftarTahun" :key="t">
                    <option :value="t" x-text="t" :selected="tahun === t"></option>
                </template>
            </select>
            <div class="telaga-kal-panah">
                <button type="button" aria-label="Bulan sebelumnya" x-on:click="geser(-1)" x-bind:disabled="! bisaMundur">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                </button>
                <button type="button" aria-label="Bulan sesudahnya" x-on:click="geser(1)" x-bind:disabled="! bisaMaju">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                </button>
            </div>
        </div>

        <div class="telaga-kal-pekan" aria-hidden="true">
            <template x-for="h in namaHari" :key="h"><span x-text="h"></span></template>
        </div>

        <div class="telaga-kal-grid" role="grid" x-on:keydown="saatTombolKalender($event)">
            <template x-for="s in sel" :key="s.iso">
                <button
                    type="button"
                    role="gridcell"
                    data-hari
                    class="telaga-kal-hari"
                    x-bind:data-iso="s.iso"
                    x-bind:class="{ 'telaga-kal-luar': s.luar, 'telaga-kal-dipilih': s.dipilih, 'telaga-kal-ini': s.ini }"
                    x-bind:aria-label="s.label"
                    x-bind:aria-selected="s.dipilih ? 'true' : 'false'"
                    x-bind:aria-disabled="s.mati ? 'true' : null"
                    x-bind:tabindex="s.fokus ? 0 : -1"
                    x-text="s.hari"
                    x-on:click="pilih(s.iso)"
                ></button>
            </template>
        </div>

        <div class="telaga-kal-kaki">
            <button type="button" x-on:click="hapus()">Hapus</button>
            <button type="button" x-on:click="pilihHariIni()">Hari ini</button>
        </div>
    </div>
    </div>

    <p class="telaga-kal-pesan" role="alert" x-cloak x-show="disentuh && pesan !== ''" x-text="pesan"></p>
</div>
