@php($pengaturan = app(\App\Support\Pengaturan::class))
@php($namaSekolah = $pengaturan->namaSekolah() ?: $pengaturan->namaAplikasi())
@php($nomorBantuan = $pengaturan->nomorBantuan())
<x-mail::layout>
    {{-- Kepala --}}
    <x-slot:header>
        <x-mail::header :url="config('app.url')">
            {{ $namaSekolah }}
        </x-mail::header>
    </x-slot:header>

    {{-- Isi --}}
    {{ $slot }}

    {{-- Tautan cadangan --}}
    @isset($subcopy)
        <x-slot:subcopy>
            <x-mail::subcopy>
                {{ $subcopy }}
            </x-mail::subcopy>
        </x-slot:subcopy>
    @endisset

    {{-- Kaki --}}
    <x-slot:footer>
        <x-mail::footer>
            {{ $namaSekolah }}.@if ($nomorBantuan !== null) Butuh bantuan? Hubungi sekolah di WhatsApp {{ $nomorBantuan }}.@endif Email ini dikirim otomatis oleh {{ $pengaturan->namaAplikasi() }}. Mohon tidak membalas email ini.
        </x-mail::footer>
    </x-slot:footer>
</x-mail::layout>
