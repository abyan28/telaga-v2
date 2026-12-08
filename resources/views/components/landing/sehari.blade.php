@props(['jadwal', 'judul'])
{{-- Sehari di sekolah (ui 9): jadwal urut jam di samping langit. Matahari mengikuti jam yang dipilih (resources/js/landing.js). --}}
<section id="sehari" data-bagian="sehari" aria-labelledby="judul-sehari" class="band layar">
    <div class="isi dua" style="--kolom: minmax(0, 1fr) minmax(0, 1.15fr)">
        <div class="langit m" data-m="zoom" role="img" aria-label="Ilustrasi matahari yang bergerak mengikuti jam kegiatan">
            <x-landing.ilustrasi nama="langit" />
        </div>
        <div>
            <x-landing.kepala :isi="$judul" id="judul-sehari" kiri style="margin-bottom: 0" />
            <ol class="jadwal" data-urut="kanan">
                @foreach ($jadwal as $satu)
                    <li tabindex="0">
                        <time datetime="{{ $satu['jam'] }}">{{ str_replace(':', '.', $satu['jam']) }}</time>
                        <div>
                            <b>{{ $satu['kegiatan'] }}</b>
                            @if ($satu['keterangan'] ?? null)
                                <span>{{ $satu['keterangan'] }}</span>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>
    </div>
</section>
