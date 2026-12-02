@props([
    'nama',
    'label',
    'petunjuk' => null,
    'galat' => null,
    'wajib' => false,
])
{{--
    Isian nominal rupiah. Yang tampil diberi titik ribuan (150.000), tetapi yang dikirim dan
    disimpan hanya angka bulat (150000), sesuai aturan uang di docs/database.md.
    Atribut wire:model atau value diteruskan ke isian tersembunyi yang berisi angka mentah.
--}}
@php
    $id = $attributes->get('id', 'isian-'.str_replace(['.', '[', ']'], '-', $nama));
    $pesan = $galat ?? ($errors ?? new \Illuminate\Support\ViewErrorBag)->first($nama);
    $deskripsi = collect([$petunjuk ? $id.'-petunjuk' : null, $pesan ? $id.'-galat' : null])->filter()->implode(' ');
    $kelasInput = 'transisi-warna angka block min-h-11 w-full rounded-kontrol border bg-permukaan py-2 pl-11 pr-3.5 text-base text-tinta placeholder:text-redup focus:border-utama-teks focus:outline-none focus:ring-2 focus:ring-utama-teks/40 disabled:cursor-not-allowed disabled:opacity-60 '
        .($pesan ? 'border-bahaya animate-getar' : 'border-garis');
@endphp
<div
    {{ $attributes->only('class') }}
    x-data="{
        tampil: '',
        format(angka) {
            const digit = String(angka ?? '').replace(/\D/g, '');
            return digit === '' ? '' : digit.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        },
        ketik(event) {
            const digit = event.target.value.replace(/\D/g, '');
            this.tampil = this.format(digit);
            event.target.value = this.tampil;
            this.$refs.mentah.value = digit;
            this.$refs.mentah.dispatchEvent(new Event('input', { bubbles: true }));
        },
    }"
    x-init="tampil = format($refs.mentah.value)"
>
    <label for="{{ $id }}" class="mb-1.5 block text-sm font-semibold text-tinta">
        {{ $label }}
        @if ($wajib)
            <span class="text-bahaya" aria-hidden="true">*</span>
            <span class="sr-only">(wajib diisi)</span>
        @endif
    </label>

    <div class="relative">
        <span class="pointer-events-none absolute inset-y-0 left-0 flex w-11 items-center justify-center text-sm font-semibold text-redup" aria-hidden="true">Rp</span>
        <input
            id="{{ $id }}"
            type="text"
            inputmode="numeric"
            autocomplete="off"
            x-bind:value="tampil"
            x-on:input="ketik($event)"
            @required($wajib)
            @if ($pesan) aria-invalid="true" @endif
            @if ($deskripsi) aria-describedby="{{ $deskripsi }}" @endif
            class="{{ $kelasInput }}"
        >
        <input type="hidden" name="{{ $nama }}" x-ref="mentah" {{ $attributes->except(['class', 'id']) }}>
    </div>

    @if ($petunjuk)
        <p id="{{ $id }}-petunjuk" class="mt-1.5 text-sm text-redup">{{ $petunjuk }}</p>
    @endif

    <x-isian.galat :id="$id" :pesan="$pesan" />
</div>
