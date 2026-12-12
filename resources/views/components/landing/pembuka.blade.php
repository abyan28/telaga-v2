@props(['pembuka', 'fakta' => [], 'adaKontak' => false, 'pratinjau' => false])
{{--
    Pembuka (ui 9): judul dengan kata berganti, gerbang lengkung berisi foto pembuka dengan dua maskot dan karya anak,
    kalimat pengantar, dua tombol, lalu fakta sekolah. Tanpa foto pembuka, gerbang berisi ilustrasi tampak depan sekolah.
    Tanpa unggahan karya anak, empat gambar krayon contoh yang tampil.
--}}
@php
    $karya = array_column($pembuka['karya'], 'url');
    $contohKarya = ['rumah', 'masjid', 'pelangi', 'bunga'];
@endphp
<section id="pembuka" data-bagian="pembuka" class="layar">
    <div class="isi pembuka">
        <x-landing.kata-berganti
            :kalimat="$pembuka['judul']"
            :kata="$pembuka['kata']"
            class="m"
            data-m="naik"
        />

        <div class="adegan">
            <div class="gerbang-wadah m" data-m="zoom" style="--d: 150ms">
                <svg class="bintang-gerbang" viewBox="-20 -20 40 40" aria-hidden="true"><path d="M0-18 5-6 18-5 8 4 11 17 0 10-11 17-8 4-18-5-5-6z" fill="#F2B632" stroke="#F2B632" stroke-width="3" stroke-linejoin="round"/></svg>
                @if ($pembuka['foto'])
                    <div class="gerbang">
                        <img src="{{ $pembuka['foto'] }}" alt="Kegiatan di {{ $pengaturan->namaSekolah() ?: 'sekolah' }}" fetchpriority="high">
                    </div>
                @else
                    <div class="gerbang" role="img" aria-label="Ilustrasi tampak depan {{ $pengaturan->namaSekolah() ?: 'sekolah' }}" data-gerbang="ilustrasi">
                        <x-landing.ilustrasi nama="sekolah" />
                    </div>
                @endif
            </div>
            <div class="kiri m" data-m="kiri" style="--d: 450ms"><x-landing.maskot jenis="peci" pose="lambai" /></div>
            <div class="kanan m" data-m="kanan" style="--d: 600ms"><x-landing.maskot jenis="kerudung" pose="hore" /></div>
            @for ($i = 0; $i < 4; $i++)
                @if ($karya === [] || isset($karya[$i]))
                    <figure class="karya k{{ $i + 1 }} m" data-m="pop" style="--d: {{ 800 + $i * 100 }}ms">
                        <div class="melayang">
                            @if ($karya === [])
                                <x-landing.ilustrasi :nama="'karya-'.$contohKarya[$i]" />
                            @else
                                <img src="{{ $karya[$i] }}" alt="Gambar karya murid" data-karya>
                            @endif
                        </div>
                    </figure>
                @endif
            @endfor
            <svg class="hias" style="left: 30%; top: 0; width: 28px" viewBox="0 0 40 40" aria-hidden="true"><path d="M28 4a17 17 0 1 0 8 27A15 15 0 0 1 28 4z" fill="#0F6B4F"/></svg>
            <svg class="hias" style="right: 28%; top: 8%; width: 22px; animation-delay: -2s" viewBox="-20 -20 40 40" aria-hidden="true"><path d="M0-18 5-6 18-5 8 4 11 17 0 10-11 17-8 4-18-5-5-6z" fill="#F2B632"/></svg>
        </div>

        <div class="teks-pembuka">
            @if ($pembuka['pengantar'])
                <p class="pengantar m" data-m="naik" style="--d: 120ms">{{ $pembuka['pengantar'] }}</p>
            @endif
            <div class="aksi m" data-m="naik" style="--d: 240ms">
                <a class="tombol emas" href="#ppdb">Lihat info pendaftaran</a>
                @if ($adaKontak)
                    <a class="tombol garis" href="#kontak">Datang ke sekolah</a>
                @endif
            </div>
            <x-landing.fakta :fakta="$fakta" data-urut="naik" data-mulai="360" />
            @if ($pratinjau && $fakta === [])
                <p class="kosong-pratinjau">Fakta sekolah: belum tampil karena belum diisi.</p>
            @endif
        </div>
    </div>
</section>
