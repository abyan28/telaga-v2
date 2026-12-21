@props(['pembiasaan', 'judul'])
{{-- Pembiasaan Islami (ui 9): maskot berdoa di samping judul, lalu kartu berilustrasi pilihan Operator. --}}
<section id="pembiasaan" data-bagian="pembiasaan" aria-labelledby="judul-pembiasaan" class="krem band layar">
    <div class="isi">
        <div class="adab-atas">
            <div class="maskot-wadah m" data-m="pop"><x-landing.maskot jenis="kerudung" pose="doa" /></div>
            <x-landing.kepala :isi="$judul" id="judul-pembiasaan" />
        </div>
        <div class="kartu-adab geser" data-urut="naik">
            @foreach ($pembiasaan as $satu)
                <article class="adab">
                    @if ($satu['foto_url'] ?? null)
                        <img class="foto-kartu" src="{{ $satu['foto_url'] }}" alt="{{ $satu['judul'] }}" width="400" height="300" loading="lazy" decoding="async">
                    @else
                        <x-landing.ilustrasi :nama="'pembiasaan-'.$satu['gambar']" />
                    @endif
                    <div>
                        <h3>{{ $satu['judul'] }}</h3>
                        @if ($satu['keterangan'] ?? null)
                            <p>{{ $satu['keterangan'] }}</p>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
        @if (count($pembiasaan) > 1)
            <p class="petunjuk-geser" aria-hidden="true">Geser untuk melihat lainnya →</p>
        @endif
    </div>
</section>
