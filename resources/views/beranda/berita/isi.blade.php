@php($sampul = ($pratinjau ?? false) ? $urlSampul : $berita->urlSampul())
<x-layouts.situs :judul="$berita->judul" :kerangka="$kerangka" :deskripsi="$berita->cuplikan(160)" :gambar="$sampul" :pratinjau="$pratinjau ?? false">
    <article class="isi halaman-berita max-w-3xl space-y-5">
        <header class="space-y-2">
            <h1 class="text-3xl leading-tight text-utama-teks sm:text-4xl">{{ $berita->judul }}</h1>
            <p class="text-sm text-redup"><time datetime="{{ $berita->terbit_pada->toDateString() }}">{{ $berita->terbit_pada->translatedFormat('j F Y') }}</time></p>
        </header>

        @if ($sampul)
            <img src="{{ $sampul }}" width="1600" height="900" alt="" class="w-full rounded-kartu">
        @endif

        {{-- Isi sudah dibersihkan dengan daftar putih saat disimpan (SimpanBerita). --}}
        <div class="isi-berita">{!! $berita->isi !!}</div>

        <x-tombol jenis="teks" :href="route('berita.daftar')">Semua Berita</x-tombol>
    </article>
</x-layouts.situs>
