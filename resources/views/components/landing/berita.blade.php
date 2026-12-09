@props(['berita', 'judul'])
{{-- Berita (ui 9): satu berita utama dan paling banyak tiga judul berikutnya, lalu tombol Semua Berita. --}}
@php($utama = $berita->first())
<section id="berita" data-bagian="berita" aria-labelledby="judul-berita" class="band layar">
    <div class="isi">
        <x-landing.kepala :isi="$judul" id="judul-berita" kiri style="margin-bottom: 24px" />
        <div class="berita-grid">
            <a class="utama-berita m" data-m="naik" href="{{ route('berita.isi', $utama->slug) }}">
                @if ($utama->urlSampul())
                    <img class="sampul" src="{{ $utama->urlSampul() }}" width="1600" height="900" alt="" loading="lazy">
                @endif
                <div>
                    <time class="tgl" datetime="{{ $utama->terbit_pada->toDateString() }}">{{ $utama->terbit_pada->format('d/m/Y') }}</time>
                    <h3>{{ $utama->judul }}</h3>
                    <p>{{ $utama->cuplikan() }}</p>
                </div>
            </a>
            <div class="daftar-berita" data-urut="kanan">
                @foreach ($berita->slice(1) as $satu)
                    <a class="kabar" href="{{ route('berita.isi', $satu->slug) }}">
                        @if ($satu->urlSampul())
                            <img class="sampul" src="{{ $satu->urlSampul() }}" width="1600" height="900" alt="" loading="lazy">
                        @else
                            <span class="sampul" aria-hidden="true"></span>
                        @endif
                        <div>
                            <time class="tgl" datetime="{{ $satu->terbit_pada->toDateString() }}">{{ $satu->terbit_pada->format('d/m/Y') }}</time>
                            <b>{{ $satu->judul }}</b>
                        </div>
                    </a>
                @endforeach
                <a class="tombol garis kecil" href="{{ route('berita.daftar') }}">Semua Berita</a>
            </div>
        </div>
    </div>
</section>
