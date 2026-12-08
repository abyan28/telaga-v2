@props(['atas', 'bawah', 'balik' => false])
{{-- Ombak pembatas antara dua bagian yang latarnya berbeda (ui 5). $atas dan $bawah: latar, krem, atau hijau. --}}
@php($warna = ['latar' => 'var(--s-bg)', 'krem' => 'var(--s-krem)', 'hijau' => 'var(--s-hijau-isi)'])
<div @class(['ombak', 'balik' => $balik]) style="--atas: {{ $warna[$atas] }}; --bawah: {{ $warna[$bawah] }}" aria-hidden="true"></div>
