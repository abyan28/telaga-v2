@props(['tombol' => 2])
{{--
    Tombol aksi halaman di dalam kartu yang dikenai aksinya (Task 14.5). Halaman memakai trait DenganAksiDiKartu.
    Layar lebar: paling banyak dua tombol terlihat, sisanya di menu ⋯, aksi berbahaya di paling bawah (AksiKartu::susun()).
    Ponsel: deretan datar yang dijadikan bilah bawah oleh resources/js/bilah-aksi.js.
--}}
@php
    $susunan = $this->aksiKartu($tombol);
@endphp
@if (count($susunan))
    <div {{ $attributes->class(['telaga-aksi-kartu']) }} wire:key="aksi-kartu-lebar">
        <x-filament::actions :actions="$susunan" />
    </div>
    <div class="telaga-aksi-kartu-ponsel" wire:key="aksi-kartu-ponsel">
        <x-filament::actions :actions="$this->aksiKartuDatar()" />
    </div>
@endif
