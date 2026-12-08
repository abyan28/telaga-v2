@props(['kegiatan', 'judul'])
{{-- Kegiatan Belajar (ui 9): ubin berikon di latar hijau. Di ponsel digeser ke samping. --}}
<section id="kegiatan" data-bagian="kegiatan" aria-labelledby="judul-kegiatan" class="hijau band layar">
    <div class="isi">
        <x-landing.kepala :isi="$judul" id="judul-kegiatan" />
        <div class="ubin geser" data-urut="naik">
            @foreach ($kegiatan as $satu)
                <article>
                    <div class="ik"><x-dynamic-component :component="'lucide-'.$satu['ikon']" aria-hidden="true" /></div>
                    <h3>{{ $satu['judul'] }}</h3>
                    @if ($satu['keterangan'] ?? null)
                        <p>{{ $satu['keterangan'] }}</p>
                    @endif
                </article>
            @endforeach
        </div>
        @if (count($kegiatan) > 1)
            <p class="petunjuk-geser" aria-hidden="true">Geser untuk melihat kegiatan lain →</p>
        @endif
    </div>
</section>
