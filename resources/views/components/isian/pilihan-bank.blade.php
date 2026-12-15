@props([
    'nama',
    'label',
    'daftar',            {{-- judul kelompok => daftar nama, dari Bank::pilihanBertingkat() --}}
    'petunjuk' => null,
    'galat' => null,
    'wajib' => false,
])
{{--
    Isian bank yang dapat dicari (spec 13.1). Satu kolom ketik: mengetik menyaring daftar, memilih salah satu mengisi
    nama bakunya, dan pilihan "Lainnya" membuka ketikan bebas (maksimal 50 karakter). Nilai yang disimpan tetap teks,
    lewat wire:model pada komponen ini. Ini hanya kemudahan pengguna: server tetap memeriksa ulang.
--}}
@php
    $id = $attributes->get('id', 'isian-'.str_replace(['.', '[', ']'], '-', $nama));
    $pesan = $galat ?? ($errors ?? new \Illuminate\Support\ViewErrorBag)->first($nama);
    $deskripsi = collect([$petunjuk ? $id.'-petunjuk' : null, $pesan ? $id.'-galat' : null, $wajib ? $id.'-klien' : null])->filter()->implode(' ');
    $kelasInput = 'transisi-warna block min-h-11 w-full rounded-kontrol border bg-permukaan px-3.5 text-base text-tinta placeholder:text-redup focus:border-utama-teks focus:outline-none focus:ring-2 focus:ring-utama-teks/40 '
        .($pesan ? 'border-bahaya animate-getar' : 'border-garis');
@endphp
<div
    {{ $attributes->only('class')->class('relative') }}
    {{ $attributes->whereStartsWith('wire:model') }}
    x-modelable="nilai"
    x-data="{
        daftar: @js($daftar),
        nilai: '',
        teks: '',
        lainnya: false,
        buka: false,
        mencari: false,
        aktif: -1,
        pesanKlien: '',
        disentuh: false,
        mulai() {
            this.selaraskan();
            this.$watch('nilai', () => { if (! this.buka) this.selaraskan(); });
        },
        {{-- Menyamakan kolom ketik dengan nilai: nama di luar daftar tampil sebagai ketikan Lainnya. --}}
        selaraskan() {
            const dalamDaftar = Object.values(this.daftar).some((nama) => nama.includes(this.nilai));
            this.lainnya = this.nilai !== '' && ! dalamDaftar;
            this.teks = this.nilai;
            this.$nextTick(() => this.periksa());
        },
        {{-- Daftar yang cocok dengan ketikan, per kelompok. Tanpa mengetik, semuanya tampil. --}}
        get hasil() {
            const kata = this.mencari ? this.teks.trim().toLowerCase() : '';
            const keluar = [];
            for (const [judul, nama] of Object.entries(this.daftar)) {
                const cocok = nama.filter((satu) => satu.toLowerCase().includes(kata));
                if (cocok.length) keluar.push({ judul, nama: cocok });
            }
            return keluar;
        },
        get rata() {
            return this.hasil.flatMap((kelompok) => kelompok.nama).concat(['__lainnya']);
        },
        pilih(satu) {
            if (satu === '__lainnya') {
                this.lainnya = true;
                this.nilai = '';
                this.teks = '';
                this.$nextTick(() => this.$refs.isian.focus());
            } else {
                this.nilai = satu;
                this.teks = satu;
            }
            this.tutup();
            this.periksa();
        },
        kembaliKeDaftar() {
            this.lainnya = false;
            this.nilai = '';
            this.teks = '';
            this.$nextTick(() => this.$refs.isian.focus());
            this.periksa();
        },
        tutup() {
            this.buka = false;
            this.mencari = false;
            this.aktif = -1;
        },
        saatDiketik() {
            if (this.lainnya) {
                this.nilai = this.teks;
            } else {
                this.mencari = true;
                this.buka = true;
                this.aktif = -1;
                this.nilai = '';
            }
            this.disentuh = true;
            this.periksa();
        },
        saatDitinggalkan() {
            this.disentuh = true;
            if (! this.lainnya) this.teks = this.nilai;
            this.tutup();
            this.periksa();
        },
        gerak(arah) {
            if (this.lainnya) return;
            this.buka = true;
            const jumlah = this.rata.length;
            this.aktif = (this.aktif + arah + jumlah) % jumlah;
            this.$nextTick(() => this.$refs.daftar?.querySelector('[data-aktif=true]')?.scrollIntoView({ block: 'nearest' }));
        },
        periksa() {
            const el = this.$refs.isian;
            el.setCustomValidity('');
            let pesan = '';
            if (el.value.trim() === '') {
                if (@js((bool) $wajib)) pesan = 'Wajib diisi.';
            } else if (el.value.length > 50) {
                pesan = 'Maksimal 50 karakter.';
            }
            this.pesanKlien = pesan;
            el.setCustomValidity(pesan);
        },
    }"
    x-init="mulai()"
    x-on:click.outside="if (buka) saatDitinggalkan()"
>
    <label for="{{ $id }}" class="mb-1.5 block text-sm font-semibold text-tinta">
        {{ $label }}
        @if ($wajib)
            <span class="text-bahaya" aria-hidden="true">*</span>
            <span class="sr-only">(wajib diisi)</span>
        @endif
    </label>

    <input
        id="{{ $id }}"
        name="{{ $nama }}"
        type="text"
        x-ref="isian"
        x-model="teks"
        autocomplete="off"
        maxlength="50"
        role="combobox"
        aria-autocomplete="list"
        aria-controls="{{ $id }}-daftar"
        x-bind:aria-expanded="buka ? 'true' : 'false'"
        x-bind:placeholder="lainnya ? 'Ketik nama bank atau dompet digital' : 'Cari atau pilih'"
        @required($wajib)
        x-on:input="saatDiketik()"
        x-on:focus="if (! lainnya) buka = true"
        x-on:click="if (! lainnya) buka = true"
        x-on:blur="if (! buka) saatDitinggalkan()"
        x-on:keydown.arrow-down.prevent="gerak(1)"
        x-on:keydown.arrow-up.prevent="gerak(-1)"
        x-on:keydown.enter="if (buka && aktif >= 0) { $event.preventDefault(); pilih(rata[aktif]); }"
        x-on:keydown.escape="tutup()"
        x-on:keydown.tab="if (buka) saatDitinggalkan()"
        x-on:invalid="disentuh = true"
        x-on:periksa-ulang="periksa()"
        x-bind:aria-invalid="pesanKlien !== '' && disentuh ? 'true' : null"
        @if ($pesan) aria-invalid="true" @endif
        @if ($deskripsi) aria-describedby="{{ $deskripsi }}" @endif
        class="{{ $kelasInput }}"
    >

    <ul
        id="{{ $id }}-daftar"
        x-ref="daftar"
        x-cloak
        x-show="buka && ! lainnya"
        x-transition.opacity.duration.150ms
        role="listbox"
        class="absolute inset-x-0 z-20 mt-1 max-h-64 overflow-y-auto rounded-kontrol border border-garis bg-permukaan py-1 shadow-lg"
    >
        <template x-for="(kelompok, i) in hasil" :key="kelompok.judul">
            <li role="presentation">
                <p class="px-3.5 pb-1 pt-2 text-xs font-semibold uppercase tracking-wide text-redup" x-text="kelompok.judul"></p>
                <ul role="group" x-bind:aria-label="kelompok.judul">
                    <template x-for="satu in kelompok.nama" :key="satu">
                        <li
                            role="option"
                            x-bind:aria-selected="satu === nilai ? 'true' : 'false'"
                            x-bind:data-aktif="rata[aktif] === satu ? 'true' : 'false'"
                            x-on:mousedown.prevent="pilih(satu)"
                            class="transisi-warna flex min-h-11 cursor-pointer items-center px-3.5 text-base text-tinta hover:bg-permukaan-2"
                            x-bind:class="{ 'bg-utama-muda': rata[aktif] === satu, 'font-semibold': satu === nilai }"
                            x-text="satu"
                        ></li>
                    </template>
                </ul>
            </li>
        </template>
        <li x-show="hasil.length === 0" class="px-3.5 py-2 text-sm text-redup">Tidak ada yang cocok. Pilih Lainnya untuk mengetik sendiri.</li>
        <li
            role="option"
            x-bind:data-aktif="rata[aktif] === '__lainnya' ? 'true' : 'false'"
            x-on:mousedown.prevent="pilih('__lainnya')"
            class="transisi-warna flex min-h-11 cursor-pointer items-center border-t border-garis px-3.5 text-base font-semibold text-utama-teks hover:bg-permukaan-2"
            x-bind:class="{ 'bg-utama-muda': rata[aktif] === '__lainnya' }"
        >Lainnya (ketik sendiri)</li>
    </ul>

    <button
        type="button"
        x-cloak
        x-show="lainnya"
        x-on:click="kembaliKeDaftar()"
        class="transisi-warna mt-1.5 inline-flex min-h-11 items-center rounded-kontrol text-sm font-semibold text-utama-teks hover:bg-utama-muda"
    >Pilih dari daftar</button>

    @if ($petunjuk)
        <p id="{{ $id }}-petunjuk" class="mt-1.5 text-sm text-redup">{{ $petunjuk }}</p>
    @endif

    <p id="{{ $id }}-klien" x-cloak x-show="disentuh && pesanKlien !== ''" x-text="pesanKlien" role="alert" class="mt-1.5 text-sm font-medium text-bahaya"></p>

    <x-isian.galat :id="$id" :pesan="$pesan" />
</div>
