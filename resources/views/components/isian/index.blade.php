@props([
    'nama',
    'label',
    'jenis' => 'text',
    'petunjuk' => null,
    'galat' => null,
    'wajib' => false,
])
{{--
    Isian teks (text, email, password, tel, date, number, dan lain-lain).
    - Label selalu ada, pesan galat ditulis di bawah isian (ui-ux bagian 4).
    - Galat diambil dari $errors jika tidak diberikan. Isian yang salah bergetar sekali.
    - jenis="password" mendapat tombol untuk melihat yang diketik (arsi 4).
    - Atribut lain, misalnya wire:model, diteruskan ke <input>.
--}}
@php
    $id = $attributes->get('id', 'isian-'.str_replace(['.', '[', ']'], '-', $nama));
    $pesan = $galat ?? ($errors ?? new \Illuminate\Support\ViewErrorBag)->first($nama);
    $deskripsi = collect([$petunjuk ? $id.'-petunjuk' : null, $pesan ? $id.'-galat' : null])->filter()->implode(' ');
    $kelasInput = 'transisi-warna block min-h-11 w-full rounded-kontrol border bg-permukaan px-3.5 text-base text-tinta placeholder:text-redup focus:border-utama-teks focus:outline-none focus:ring-2 focus:ring-utama-teks/40 disabled:cursor-not-allowed disabled:opacity-60 '
        .($pesan ? 'border-bahaya animate-getar' : 'border-garis');
@endphp
<div {{ $attributes->only('class') }} @if ($jenis === 'password') x-data="{ lihat: false }" @endif>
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
            @if ($jenis === 'password')
                x-bind:type="lihat ? 'text' : 'password'"
                type="password"
            @else
                type="{{ $jenis }}"
            @endif
            @required($wajib)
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

    <x-isian.galat :id="$id" :pesan="$pesan" />
</div>
