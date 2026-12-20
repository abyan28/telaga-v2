@props([
    'nama',
    'label',
    'jenis' => 'text',
    'petunjuk' => null,
    'galat' => null,
    'wajib' => false,
    'angka' => false,        {{-- hanya digit: huruf ditolak sejak diketik, papan angka di ponsel --}}
    'panjangMin' => null,    {{-- jumlah karakter (digit jika angka) paling sedikit --}}
    'panjangMax' => null,    {{-- jumlah karakter (digit jika angka) paling banyak --}}
    'pola' => null,          {{-- ekspresi reguler JavaScript, tanpa garis miring di tepi --}}
    'pesanPola' => null,     {{-- pesan jika isian tidak cocok dengan pola --}}
    'samaDengan' => null,    {{-- id isian lain yang isinya harus sama, misalnya "ulangi kata sandi" --}}
    'pesanSama' => null,     {{-- pesan jika isian tidak sama dengan isian lain --}}
])
{{--
    Isian teks (text, email, password, tel, date, number, dan lain-lain).
    - Label selalu ada, pesan galat ditulis di bawah isian (ui-ux bagian 4).
    - Galat dari server diambil dari $errors jika tidak diberikan. Isian yang salah bergetar sekali.
    - jenis="password" mendapat tombol untuk melihat yang diketik (arsi 4).
    - Validasi di peramban (ui-ux bagian 4): wajib, angka saja, panjang, dan pola. Pesan berbahasa Indonesia
      tampil setelah isian diubah lalu ditinggalkan (atau saat formulir dikirim), lalu diperbarui setiap kali
      diketik. Isian yang hanya dilewati tanpa diubah, misalnya isian autofocus saat latar diklik, tidak ditandai. Pesan yang sama dipakai
      sebagai pesan bawaan peramban, sehingga formulir tidak terkirim selama isian masih salah.
      Ini hanya kemudahan pengguna: server tetap memeriksa ulang semua aturan.
    - Atribut lain, misalnya wire:model, diteruskan ke <input>.
--}}
@if ($jenis === 'date')
    {{-- Tanggal memakai Kalender Telaga (Task 14.3), bukan isian date bawaan peramban. --}}
    <x-isian.tanggal :nama="$nama" :label="$label" :petunjuk="$petunjuk" :galat="$galat" :wajib="$wajib" {{ $attributes }} />
@else
@php
    $id = $attributes->get('id', 'isian-'.str_replace(['.', '[', ']'], '-', $nama));
    $pesan = $galat ?? ($errors ?? new \Illuminate\Support\ViewErrorBag)->first($nama);
    $kelasInput = 'transisi-warna block min-h-11 w-full rounded-kontrol border bg-permukaan px-3.5 text-base text-tinta placeholder:text-redup focus:border-utama-teks focus:outline-none focus:ring-2 focus:ring-utama-teks/40 disabled:cursor-not-allowed disabled:opacity-60 '
        .($pesan ? 'border-bahaya animate-getar' : 'border-garis');
    $aturanKlien = [
        'wajib' => (bool) $wajib,
        'angka' => (bool) $angka,
        'min' => $panjangMin,
        'max' => $panjangMax,
        'pola' => $pola,
        'pesanPola' => $pesanPola ?? 'Format isian belum sesuai.',
        'samaDengan' => $samaDengan,
        'pesanSama' => $pesanSama ?? 'Isian belum sama.',
        'satuan' => $angka ? 'digit' : 'karakter',
    ];
    // Jenis yang punya pemeriksaan bawaan peramban (format email, rentang tanggal, dan sebagainya)
    // juga diperiksa, dengan pesan berbahasa Indonesia dari resources/js/validasi.js.
    $punyaAturanKlien = $wajib || $angka || $panjangMin !== null || $panjangMax !== null || $pola !== null || $samaDengan !== null
        || in_array($jenis, ['email', 'url', 'number', 'date', 'time', 'datetime-local', 'month'], true)
        || $attributes->hasAny(['min', 'max', 'step', 'pattern', 'minlength', 'maxlength']);
    $deskripsi = collect([$petunjuk ? $id.'-petunjuk' : null, $pesan ? $id.'-galat' : null, $punyaAturanKlien ? $id.'-klien' : null])->filter()->implode(' ');
@endphp
<div
    {{ $attributes->only('class') }}
    x-data="{
        lihat: false,
        aturan: @js($aturanKlien),
        pesanKlien: '',
        disentuh: false,
        diubah: false,
        periksa() {
            const el = this.$refs.isian;
            const a = this.aturan;
            const nilai = el.value;
            let pesan = '';

            el.setCustomValidity('');

            if (nilai.trim() === '') {
                if (a.wajib) pesan = 'Wajib diisi.';
            } else if (a.min !== null && a.min === a.max && nilai.length !== a.min) {
                pesan = 'Harus tepat ' + a.min + ' ' + a.satuan + '.';
            } else if (a.min !== null && nilai.length < a.min) {
                pesan = 'Minimal ' + a.min + ' ' + a.satuan + '.';
            } else if (a.max !== null && nilai.length > a.max) {
                pesan = 'Maksimal ' + a.max + ' ' + a.satuan + '.';
            } else if (a.pola && ! new RegExp(a.pola).test(nilai)) {
                pesan = a.pesanPola;
            } else if (a.samaDengan && nilai !== (document.getElementById(a.samaDengan)?.value ?? nilai)) {
                pesan = a.pesanSama;
            }

            if (pesan === '') pesan = window.pesanBawaanPeramban?.(el) ?? '';

            this.pesanKlien = pesan;
            el.setCustomValidity(pesan);
        },
        saatDiketik() {
            const el = this.$refs.isian;
            this.diubah = true;

            if (this.aturan.angka && /\D/.test(el.value)) {
                el.value = el.value.replace(/\D/g, '');
                el.dispatchEvent(new Event('input', { bubbles: true }));
                this.periksa();
                this.pesanKlien = 'Hanya boleh diisi angka.';
                this.disentuh = true;

                return;
            }

            this.periksa();
        },
    }"
    @if ($punyaAturanKlien)
        {{-- Ditunda satu langkah: wire:model baru mengisi nilai isian setelah x-init ini berjalan. --}}
        x-init="$nextTick(() => periksa())"
    @endif
    @if ($samaDengan)
        {{-- Isian yang dibandingkan berubah: periksa ulang, agar pesan tidak basi. --}}
        x-on:input.window="if ($event.target.id === aturan.samaDengan) periksa()"
    @endif
>
    <label for="{{ $id }}" class="mb-1.5 block text-sm font-semibold text-tinta">
        {{ $label }}
        @if ($wajib)
            <span class="text-bahaya" aria-hidden="true">*</span>
            <span class="sr-only">(wajib diisi)</span>
        @endif
    </label>

    <div class="relative">
        <input
            id="{{ $id }}"
            name="{{ $nama }}"
            x-ref="isian"
            @if ($jenis === 'password')
                x-bind:type="lihat ? 'text' : 'password'"
                type="password"
            @else
                type="{{ $jenis }}"
            @endif
            @required($wajib)
            @if ($angka) inputmode="numeric" @endif
            @if ($panjangMax !== null) maxlength="{{ $panjangMax }}" @endif
            @if ($punyaAturanKlien)
                x-on:input="saatDiketik()"
                x-on:change="periksa()"
                x-on:blur="if (diubah) disentuh = true; periksa()"
                x-on:invalid="disentuh = true"
                x-on:periksa-ulang="periksa()"
            @endif
            x-bind:aria-invalid="pesanKlien !== '' && disentuh ? 'true' : null"
            @if ($pesan) aria-invalid="true" @endif
            @if ($deskripsi) aria-describedby="{{ $deskripsi }}" @endif
            {{ $attributes->except(['class', 'id'])->class([$kelasInput, 'pr-12' => $jenis === 'password']) }}
        >

        @if ($jenis === 'password')
            <button
                type="button"
                x-on:click="lihat = ! lihat"
                x-bind:aria-pressed="lihat"
                aria-label="Tampilkan kata sandi"
                class="transisi-warna absolute inset-y-0 right-0 flex w-11 items-center justify-center rounded-r-kontrol text-redup hover:text-tinta"
            >
                <x-heroicon-o-eye class="size-5" x-show="! lihat" />
                <x-heroicon-o-eye-slash class="size-5" x-show="lihat" x-cloak />
            </button>
        @endif
    </div>

    @if ($petunjuk)
        <p id="{{ $id }}-petunjuk" class="mt-1.5 text-sm text-redup">{{ $petunjuk }}</p>
    @endif

    {{-- Pesan dari pemeriksaan di peramban. Kosong dan tersembunyi sampai ada yang perlu diperbaiki. --}}
    @if ($punyaAturanKlien)
        <p
            id="{{ $id }}-klien"
            x-cloak
            x-show="disentuh && pesanKlien !== ''"
            x-text="pesanKlien"
            role="alert"
            class="mt-1.5 text-sm font-medium text-bahaya"
        ></p>
    @endif

    <x-isian.galat :id="$id" :pesan="$pesan" />
</div>
@endif
