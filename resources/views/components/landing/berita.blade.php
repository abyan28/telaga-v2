@props(['berita'])
{{-- Berita: satu berita utama dan paling banyak tiga judul berikutnya. --}}
<section id="berita" data-bagian="berita" aria-labelledby="judul-berita" class="bg-permukaan-2">
    <div class="mx-auto max-w-6xl space-y-7 px-6 py-18">
        <h2 id="judul-berita" class="muncul text-3xl font-extrabold text-utama-teks">Berita Sekolah</h2>
        <div @class(['grid items-start gap-6', 'lg:grid-cols-[2fr_1fr]' => $berita->count() > 1])>
            <x-beranda.kartu-berita :berita="$berita->first()" cuplikan class="muncul" />
            @if ($berita->count() > 1)
                <ul class="divide-y divide-garis border-y border-garis">
                    @foreach ($berita->slice(1) as $satu)
                        <li class="muncul">
                            <a href="{{ route('berita.isi', $satu->slug) }}" class="transisi-warna block py-4 hover:text-utama-teks">
                                <span class="block text-sm text-redup">{{ $satu->terbit_pada->translatedFormat('j F Y') }}</span>
                                <span class="mt-1 block font-bold">{{ $satu->judul }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
        <x-tombol jenis="teks" :href="route('berita.daftar')">Semua Berita</x-tombol>
    </div>
</section>
