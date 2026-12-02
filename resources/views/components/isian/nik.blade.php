@props([
    'nama' => 'nik',
    'label' => 'NIK',
    'petunjuk' => 'Tepat 16 digit angka, sesuai kartu keluarga atau akta kelahiran.',
    'galat' => null,
    'wajib' => false,
])
{{--
    Isian NIK atau Nomor KK: hanya angka, tepat 16 digit (docs/database.md, Tipe data).
    Aturan yang sama diperiksa ulang di server oleh action yang menyimpan datanya.
--}}
<x-isian
    :nama="$nama"
    :label="$label"
    :petunjuk="$petunjuk"
    :galat="$galat"
    :wajib="$wajib"
    :angka="true"
    :panjang-min="16"
    :panjang-max="16"
    {{ $attributes }}
/>
