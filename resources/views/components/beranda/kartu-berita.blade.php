@props(['berita', 'cuplikan' => false])
{{-- Kartu satu berita: sampul, judul, tanggal terbit, dan cuplikan isi bila diminta. --}}
<a href="{{ route('berita.isi', $berita->slug) }}" {{ $attributes->class('transisi-warna group block overflow-hidden rounded-kartu border border-garis bg-permukaan hover:border-utama') }}>
    @if ($berita->urlSampul())
        <img src="{{ $berita->urlSampul() }}" width="1600" height="900" alt="" loading="lazy" class="aspect-video w-full object-cover">
    @endif
    <span class="block p-5">
        <span class="block text-sm text-redup">{{ $berita->terbit_pada->translatedFormat('j F Y') }}</span>
        <span class="mt-1 block text-lg font-bold text-tinta group-hover:text-utama-teks">{{ $berita->judul }}</span>
        @if ($cuplikan)
            <span class="mt-2 block text-sm text-redup">{{ $berita->cuplikan() }}</span>
        @endif
    </span>
</a>
