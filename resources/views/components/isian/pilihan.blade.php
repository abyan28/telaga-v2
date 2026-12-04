@props([
    'nama',
    'label',
    'petunjuk' => null,
    'galat' => null,
    'wajib' => false,
    'kosong' => null,
])
{{--
    Isian pilihan (select). Isi <option> diberikan lewat slot. $kosong = tulisan pilihan awal, misalnya "Pilih kelas".
    Jika wajib, pilihan awal tidak boleh dibiarkan: pesan "Pilih salah satu." tampil di bawahnya dan formulir tidak terkirim.
    Pemeriksaan ini hanya kemudahan pengguna, server tetap memeriksa ulang.
--}}
@php
    $id = $attributes->get('id', 'isian-'.str_replace(['.', '[', ']'], '-', $nama));
    $pesan = $galat ?? ($errors ?? new \Illuminate\Support\ViewErrorBag)->first($nama);
    $deskripsi = collect([$petunjuk ? $id.'-petunjuk' : null, $pesan ? $id.'-galat' : null, $wajib ? $id.'-klien' : null])->filter()->implode(' ');
    $kelasInput = 'transisi-warna block min-h-11 w-full rounded-kontrol border bg-permukaan px-3.5 text-base text-tinta focus:border-utama-teks focus:outline-none focus:ring-2 focus:ring-utama-teks/40 disabled:cursor-not-allowed disabled:opacity-60 '
        .($pesan ? 'border-bahaya animate-getar' : 'border-garis');
@endphp
<div
    {{ $attributes->only('class') }}
    x-data="{
        pesanKlien: '',
        disentuh: false,
        diubah: false,
        periksa() {
            const el = this.$refs.isian;
            el.setCustomValidity('');
            this.pesanKlien = window.pesanBawaanPeramban?.(el) ?? '';
            el.setCustomValidity(this.pesanKlien);
        },
    }"
    {{-- Ditunda satu langkah: wire:model baru memilih nilai setelah x-init ini berjalan. --}}
    @if ($wajib) x-init="$nextTick(() => periksa())" @endif
>
    <label for="{{ $id }}" class="mb-1.5 block text-sm font-semibold text-tinta">
        {{ $label }}
        @if ($wajib)
            <span class="text-bahaya" aria-hidden="true">*</span>
            <span class="sr-only">(wajib diisi)</span>
        @endif
    </label>

    <select
        id="{{ $id }}"
        name="{{ $nama }}"
        x-ref="isian"
        @required($wajib)
        @if ($wajib)
            x-on:change="diubah = true; periksa()"
            x-on:blur="if (diubah) disentuh = true; periksa()"
            x-on:invalid="disentuh = true"
            x-on:periksa-ulang="periksa()"
        @endif
        x-bind:aria-invalid="pesanKlien !== '' && disentuh ? 'true' : null"
        @if ($pesan) aria-invalid="true" @endif
        @if ($deskripsi) aria-describedby="{{ $deskripsi }}" @endif
        {{ $attributes->except(['class', 'id'])->class($kelasInput) }}
    >
        @if ($kosong)
            <option value="">{{ $kosong }}</option>
        @endif
        {{ $slot }}
    </select>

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
