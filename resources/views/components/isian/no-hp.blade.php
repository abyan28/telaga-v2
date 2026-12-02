@props([
    'nama' => 'no_hp',
    'label' => 'Nomor HP',
    'petunjuk' => '9 sampai 14 digit angka, misalnya 081234567890.',
    'galat' => null,
    'wajib' => false,
])
{{--
    Isian nomor HP: hanya angka, 9 sampai 14 digit (docs/database.md, Tipe data).
    Aturan yang sama diperiksa ulang di server oleh action yang menyimpan datanya.
--}}
<x-isian
    :nama="$nama"
    :label="$label"
    jenis="tel"
    :petunjuk="$petunjuk"
    :galat="$galat"
    :wajib="$wajib"
    :angka="true"
    :panjang-min="9"
    :panjang-max="14"
    autocomplete="tel"
    {{ $attributes }}
/>
