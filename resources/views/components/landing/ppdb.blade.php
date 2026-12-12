@props(['ppdb', 'langkah', 'judul', 'pratinjau' => false])
{{--
    PPDB (ui 9, alur 13) di latar hijau: status, info periode dari data PPDB, tombol formulir, dan maskot menunjuk.
    Lalu Langkah Mendaftar dan tanya jawab yang diisi Operator.
--}}
@php($periode = $ppdb['periode'])
<section id="ppdb" data-bagian="ppdb" aria-labelledby="judul-ppdb" class="hijau band layar">
    <div class="isi dua ppdb-info" style="--kolom: minmax(0, 1.3fr) minmax(0, 1fr)">
        <div>
            @if ($periode)
                <span class="status m" data-m="pop"><i></i>{{ $periode['penuh'] ? 'Kuota penuh' : 'Pendaftaran dibuka' }}</span>
                <h2 id="judul-ppdb" class="pecah">PPDB {{ $periode['tahun'] }} {{ $periode['tutup'] ? 'dibuka sampai '.$periode['tutup'] : 'sedang dibuka' }}</h2>
                <p class="sub m" data-m="naik">Isi formulir dari rumah. Sekolah memeriksa berkas dan mengabari lewat email.</p>
                <dl class="rincian" data-urut="naik">
                    <div><dt>Syarat usia</dt><dd>{{ $periode['syaratUsia'] }}</dd></div>
                    @if ($periode['biaya'] !== null)
                        <div><dt>Biaya pendaftaran</dt><dd class="angka">{{ \App\Support\Rupiah::format($periode['biaya']) }}</dd></div>
                    @endif
                    @if ($periode['dokumen'])
                        <div class="lebar"><dt>Dokumen wajib</dt><dd>{{ implode(', ', $periode['dokumen']) }}</dd></div>
                    @endif
                </dl>
                @if ($periode['penuh'])
                    <p class="catatan-penuh" data-ppdb="penuh">Kuota sudah penuh. Formulir yang dikirim masuk daftar tunggu.</p>
                @endif
                <div class="m" data-m="naik"><a class="tombol emas" href="{{ \App\Support\AlamatSitus::urlSistem('/ppdb/daftar') }}">Isi Formulir Pendaftaran</a></div>
            @else
                <span class="status tutup m" data-m="pop"><i></i>Belum dibuka</span>
                <h2 id="judul-ppdb" class="pecah">Penerimaan murid baru</h2>
                <p class="sub m" data-m="naik" data-ppdb="tutup">Pendaftaran belum dibuka.</p>
                @if ($ppdb['berikutnya'])
                    <dl class="rincian" data-urut="naik">
                        <div class="lebar"><dt>Perkiraan dibuka</dt><dd>{{ $ppdb['berikutnya'] }}</dd></div>
                    </dl>
                @endif
            @endif
        </div>
        <div class="ppdb-maskot m" data-m="kanan"><x-landing.maskot jenis="peci" pose="tunjuk-kiri" /></div>
    </div>
</section>
<section class="hijau band" style="padding-top: 0" aria-labelledby="judul-langkah">
    @if ($pratinjau && ! $ppdb['tanyaJawab'])
        <p class="isi kosong-pratinjau">Tanya jawab: belum tampil karena belum diisi.</p>
    @endif
    <div @class(['isi', 'dua' => $ppdb['tanyaJawab']]) @style(['align-items: start', 'max-width: 720px' => ! $ppdb['tanyaJawab']])>
        <div>
            <h2 id="judul-langkah" class="pecah sub-judul">{{ $judul['langkah']['judul'] }}</h2>
            <ol class="langkah" data-urut="kiri">
                @foreach ($langkah as $satu)
                    <li><div><b>{{ $satu['judul'] }}</b><span>{{ $satu['keterangan'] }}</span></div></li>
                @endforeach
            </ol>
        </div>
        @if ($ppdb['tanyaJawab'])
            <div>
                <h2 class="pecah sub-judul">{{ $judul['tanya']['judul'] }}</h2>
                <div class="tanya" data-urut="kanan">
                    @foreach ($ppdb['tanyaJawab'] as $butir)
                        <details>
                            <summary>{{ $butir['pertanyaan'] }}</summary>
                            <p>{{ $butir['jawaban'] }}</p>
                        </details>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</section>
