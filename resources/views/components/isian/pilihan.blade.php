@props([
    'nama',
    'label',
    'petunjuk' => null,
    'galat' => null,
    'wajib' => false,
    'kosong' => null,
    'batasDari' => null,
    'pesanBatas' => null,
])
{{--
    Isian pilihan (dropdown). Isi <option> diberikan lewat slot. $kosong = tulisan pilihan awal, misalnya "Pilih kelas".
    Tampilannya dropdown buatan sendiri (Alpine.data 'pilihanTelaga' di resources/js/isian.js) yang sama dengan dropdown
    Filament di panel staf, di semua perangkat. <select> aslinya tetap ada (tersembunyi) sebagai sumber nilai, sehingga
    wire:model dan pengiriman formulir tidak berubah. Isian opsional mendapat baris pertama "Tidak dipilih" untuk
    mengosongkan pilihan. Daftar panjang (lebih dari 8 pilihan) mendapat kotak cari.
    Jika wajib, pilihan awal tidak boleh dibiarkan: pesan "Pilih salah satu." tampil di bawahnya dan formulir tidak terkirim.
    Pemeriksaan ini hanya kemudahan pengguna, server tetap memeriksa ulang.
--}}
@php
    $id = $attributes->get('id', 'isian-'.str_replace(['.', '[', ']'], '-', $nama));
    $pesan = $galat ?? ($errors ?? new \Illuminate\Support\ViewErrorBag)->first($nama);
    $deskripsi = collect([$petunjuk ? $id.'-petunjuk' : null, $pesan ? $id.'-galat' : null, $wajib ? $id.'-klien' : null])->filter()->implode(' ');
@endphp
<div
    {{ $attributes->only('class') }}
    x-data="pilihanTelaga(@js(['wajib' => (bool) $wajib, 'kosong' => $kosong ?? 'Pilih salah satu', 'batasDari' => $batasDari, 'pesanBatas' => $pesanBatas]))"
    x-on:click.outside="tutup()"
    @if ($batasDari) x-on:isian-pilihan-berubah.window="if (diubah) { disentuh = true; periksa() }" @endif
>
    <label id="{{ $id }}-label" for="{{ $id }}" class="mb-1.5 block text-sm font-semibold text-tinta">
        {{ $label }}
        @if ($wajib)
            <span class="text-bahaya" aria-hidden="true">*</span>
            <span class="sr-only">(wajib diisi)</span>
        @endif
    </label>

    <div class="telaga-pil">
        <select
            id="{{ $id }}"
            name="{{ $nama }}"
            x-ref="isian"
            tabindex="-1"
            @required($wajib)
            x-on:focus="$refs.tombol.focus()"
            @if ($wajib)
                x-on:change="diubah = true; periksa()"
                x-on:invalid="disentuh = true"
                x-on:periksa-ulang="periksa()"
            @endif
            {{ $attributes->except(['class', 'id'])->class('telaga-pil-asli') }}
        >
            @if ($kosong)
                <option value="">{{ $kosong }}</option>
            @endif
            {{ $slot }}
        </select>

        <button
            type="button"
            x-ref="tombol"
            id="{{ $id }}-tombol"
            class="telaga-pil-tombol {{ $pesan ? 'border-bahaya animate-getar' : '' }}"
            role="combobox"
            aria-haspopup="listbox"
            aria-controls="{{ $id }}-daftar"
            x-bind:aria-expanded="buka ? 'true' : 'false'"
            aria-labelledby="{{ $id }}-label {{ $id }}-tombol"
            x-bind:aria-invalid="pesanKlien !== '' && disentuh ? 'true' : null"
            @if ($pesan) aria-invalid="true" @endif
            @if ($deskripsi) aria-describedby="{{ $deskripsi }}" @endif
            x-on:click="buka ? tutup() : bukaDaftar()"
            x-on:keydown="saatTombol($event)"
            x-on:blur="if (diubah && ! buka) { disentuh = true; periksa() }"
        >
            <span class="telaga-pil-teks" x-bind:class="{ 'telaga-pil-teks-kosong': kosong }" x-text="teks">{{ $kosong ?? 'Pilih salah satu' }}</span>
            <x-heroicon-o-chevron-down class="telaga-pil-panah" aria-hidden="true" />
        </button>

        <div
            id="{{ $id }}-daftar"
            x-ref="panel"
            x-cloak
            x-show="buka"
            x-transition.opacity.duration.120ms
            tabindex="-1"
            class="telaga-pil-panel"
            x-bind:class="{ 'telaga-pil-ke-atas': keAtas }"
            x-on:keydown="saatDaftar($event)"
        >
            <div class="telaga-pil-cari" x-show="perluCari">
                <input
                    type="text" inputmode="search"
                    x-ref="cari"
                    x-model="cari"
                    x-on:input="aktif = baris.findIndex((b) => ! b.mati)"
                    placeholder="Cari"
                    aria-label="Cari pilihan"
                    autocomplete="off"
                >
            </div>
            <div role="listbox" aria-label="{{ $label }}">
                <template x-for="(b, i) in baris" :key="b.nilai === '' ? '__kosong' : b.nilai">
                    <div>
                        <p class="telaga-pil-judul" x-show="b.judulBaru" x-text="b.kelompok"></p>
                        <div
                            role="option"
                            x-bind:id="'{{ $id }}-opsi-' + i"
                            class="telaga-pil-opsi"
                            x-bind:class="{ 'telaga-pil-opsi-kosong': b.khusus }"
                            x-bind:aria-selected="b.nilai === nilai && ! (b.khusus && nilai !== '') ? 'true' : 'false'"
                            x-bind:aria-disabled="b.mati ? 'true' : null"
                            x-bind:data-aktif="i === aktif ? 'true' : 'false'"
                            x-on:mousedown.prevent
                            x-on:click="pilih(b)"
                            x-on:mousemove="if (! b.mati) aktif = i"
                        >
                            <span x-text="b.teks"></span>
                            <x-heroicon-o-check class="telaga-pil-centang" x-show="b.nilai === nilai && ! b.khusus" aria-hidden="true" />
                        </div>
                    </div>
                </template>
                <p class="telaga-pil-tidak-ada" x-show="baris.length === 0">Tidak ada pilihan yang cocok.</p>
            </div>
        </div>
    </div>

    @if ($petunjuk)
        <p id="{{ $id }}-petunjuk" class="mt-1.5 text-sm text-redup">{{ $petunjuk }}</p>
    @endif

    <p
        id="{{ $id }}-klien"
        x-cloak
        x-show="disentuh && pesanKlien !== ''"
        x-text="pesanKlien"
        role="alert"
        class="mt-1.5 text-sm font-medium text-bahaya"
    ></p>

    <x-isian.galat :id="$id" :pesan="$pesan" />
</div>
