@props(['fasilitas', 'judul'])
{{-- Fasilitas (ui 9): kartu dengan ilustrasi berbingkai lengkung pilihan Operator. --}}
<section id="fasilitas" data-bagian="fasilitas" aria-labelledby="judul-fasilitas" class="band layar">
    <div class="isi">
        <x-landing.kepala :isi="$judul" id="judul-fasilitas" />
        <div class="fasilitas-grid geser" data-urut="zoom">
            @foreach ($fasilitas as $satu)
                <article class="fas">
                    <div class="gb">
                        @if ($satu['foto_url'] ?? null)
                            <img src="{{ $satu['foto_url'] }}" alt="{{ $satu['nama'] }}" width="400" height="300" loading="lazy" decoding="async">
                        @else
                            <x-landing.ilustrasi :nama="'fasilitas-'.$satu['gambar']" />
                        @endif
                    </div>
                    <div>
                        <h3>{{ $satu['nama'] }}</h3>
                        @if ($satu['keterangan'] ?? null)
                            <p>{{ $satu['keterangan'] }}</p>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
        @if (count($fasilitas) > 1)
            <p class="petunjuk-geser" aria-hidden="true">Geser untuk melihat lainnya →</p>
        @endif
    </div>
</section>
