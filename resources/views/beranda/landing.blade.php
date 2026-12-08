<x-layouts.situs :kerangka="$kerangka">
    {{-- Urutan bagian mengikuti ui-ux bagian 9. Bagian yang kosong tidak tampil (alur 13). --}}
    <x-landing.pembuka :pembuka="$pembuka" :fakta="$fakta" :ada-kontak="$kontak !== null" />
    <x-landing.pola-motif class="pita-hijau py-2.5" />

    @if ($profil)
        <x-landing.profil :profil="$profil" />
    @endif

    <x-landing.ppdb :ppdb="$ppdb" />

    @if ($berita->isNotEmpty())
        <x-landing.berita :berita="$berita" />
    @endif

    @if ($galeri)
        <x-landing.galeri :foto="$galeri" />
    @endif

    @if ($kontak)
        <x-landing.pola-motif class="pita-hijau py-2.5" />
        <x-landing.kontak :kontak="$kontak" />
    @endif
</x-layouts.situs>
