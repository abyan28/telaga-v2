@props([
    'nama',
    'label',
    'petunjuk' => null,
    'galat' => null,
    'wajib' => false,
    'min' => null,
    'max' => null,
    'sesudah' => null,   {{-- jalur wire:model isian tanggal mulai; tanggal ini dibatasi sejak tanggal itu --}}
])
{{--
    Isian tanggal untuk portal wali dan formulir PPDB (dipakai lewat <x-isian jenis="date">). Memakai Kalender Telaga
    (x-kalender), sama dengan DatePicker panel staf. Nilai ke Livewire lewat atribut wire:model seperti isian lain.
--}}
@php
    $id = $attributes->get('id', 'isian-'.str_replace(['.', '[', ']'], '-', $nama));
    $pesan = $galat ?? ($errors ?? new \Illuminate\Support\ViewErrorBag)->first($nama);
    $atributModel = collect($attributes->getAttributes())->keys()->first(fn ($k) => str_starts_with($k, 'wire:model'));
    $jalur = $atributModel ? $attributes->get($atributModel) : null;
    $live = $atributModel !== null && str_contains($atributModel, '.live');
    $deskripsi = collect([$petunjuk ? $id.'-petunjuk' : null, $pesan ? $id.'-galat' : null])->filter()->implode(' ');
@endphp
<div {{ $attributes->only('class') }}>
    <label for="{{ $id }}" class="mb-1.5 block text-sm font-semibold text-tinta">
        {{ $label }}
        @if ($wajib)
            <span class="text-bahaya" aria-hidden="true">*</span>
            <span class="sr-only">(wajib diisi)</span>
        @endif
    </label>

    <x-kalender
        :id="$id"
        :nama="$nama"
        :state-path="$jalur"
        :live="$live"
        :min="$min"
        :max="$max"
        :tidak-sebelum="$sesudah"
        :wajib="$wajib"
        :tidak-sah="(bool) $pesan"
        :deskripsi="$deskripsi ?: null"
    />

    @if ($petunjuk)
        <p id="{{ $id }}-petunjuk" class="mt-1.5 text-sm text-redup">{{ $petunjuk }}</p>
    @endif

    <x-isian.galat :id="$id" :pesan="$pesan" />
</div>
