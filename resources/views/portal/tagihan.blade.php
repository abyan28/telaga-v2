@php($anak = auth()->user() === null ? null : app(\App\Support\Portal\AnakWali::class)->terpilih(auth()->user()))
<x-layouts.portal :judul="$anak === null ? 'Tagihan' : 'Tagihan '.\App\Support\Portal\AnakWali::namaDepan($anak['nama'])" lebar="penuh" :remah-judul="false">
    <livewire:keuangan.tagihan-wali />
</x-layouts.portal>
