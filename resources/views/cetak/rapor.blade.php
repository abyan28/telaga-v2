{{-- PDF rapor (alur 9, Template dan Cetak; arsi 6, PDF rapor; spec 7.1): A4 tegak untuk dompdf, huruf Arimo. Kaki halaman ditulis RaporPdf. --}}
@php
    use App\Support\Rapor\KotakFoto;
    use Carbon\CarbonImmutable;

    $huruf = fn (string $berkas): string => str_replace('\\', '/', resource_path('fonts/'.$berkas));
    // Latar bawaan dari template Word; Operator dapat menggantinya lewat halaman Tampilan Rapor (App\Support\Rapor\LatarRapor).
    $latar = app(\App\Support\Rapor\LatarRapor::class);
    $latarRapor = $latar->rapor();
    $latarDokumentasi = $latar->dokumentasi();
    // Buku induk tidak mencetak latar hias; judul lampiran yang menjadi bagian gambarnya diganti teks.
    $tanpaLatar = (bool) ($isi['tanpa_latar'] ?? false);
    // Pratinjau draf dapat belum punya tanggal pembagian rapor.
    $tanggal = $isi['pengesahan']['tanggal'] === null ? '....................' : CarbonImmutable::parse($isi['pengesahan']['tanggal'])->locale('id')->translatedFormat('j F Y');
    $baris = fn (string $teks): array => array_values(array_filter(array_map('trim', preg_split('/\R/', $teks) ?: [])));
    // Kotak foto lampiran: tetap, supaya baris tabel seragam dan foto tidak terpotong (arsi 6).
    $kotakLebar = 56.0;
    $kotakTinggi = 38.0;
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rapor {{ $isi['murid']['nama'] }}</title>
    <style>
        @font-face { font-family: 'Arimo'; font-style: normal; font-weight: normal; src: url('{{ $huruf('arimo/Arimo-Regular.ttf') }}') format('truetype'); }
        @font-face { font-family: 'Arimo'; font-style: normal; font-weight: bold; src: url('{{ $huruf('arimo/Arimo-Bold.ttf') }}') format('truetype'); }
        @font-face { font-family: 'Arimo'; font-style: italic; font-weight: normal; src: url('{{ $huruf('arimo/Arimo-Italic.ttf') }}') format('truetype'); }
        @font-face { font-family: 'Arimo'; font-style: italic; font-weight: bold; src: url('{{ $huruf('arimo/Arimo-BoldItalic.ttf') }}') format('truetype'); }
        @font-face { font-family: 'Tinos'; font-style: normal; font-weight: bold; src: url('{{ $huruf('tinos/Tinos-Bold.ttf') }}') format('truetype'); }
        @font-face { font-family: 'Carlito'; font-style: normal; font-weight: normal; src: url('{{ $huruf('carlito/Carlito-Regular.ttf') }}') format('truetype'); }
        @page { margin: 20mm 20mm 27mm 25.4mm; }
        * { box-sizing: border-box; }
        /* Huruf, ukuran, dan format mengikuti template Word: Arial 12 pt (Arimo), judul Times New Roman 14 pt tebal (Tinos). */
        body { font-family: 'Arimo', sans-serif; font-size: 12pt; line-height: 1.2; color: #000; margin: 0; }
        table { width: 100%; border-collapse: collapse; }
        .halaman-baru { page-break-before: always; }
        .tengah { text-align: center; }

        /* Latar dan gambar anak-anak di kaki halaman: dipasang tetap di setiap halaman, di belakang isi (letak mengikuti template). */
        .latar-halaman { position: fixed; left: -40.6mm; top: -19.3mm; width: 224.7mm; height: 297.7mm; z-index: -1; }

        .kepala td { vertical-align: middle; }
        .kepala .logo { width: 20mm; }
        .kepala .logo img { width: 16mm; height: 20mm; }
        .kepala .judul { font-family: 'Tinos', 'Times New Roman', serif; font-size: 14pt; font-weight: bold; line-height: 1.25; padding-right: 12mm; }
        .garis { border-bottom: 0.75pt solid #999; margin: 3mm 0 4mm; }
        .identitas { margin-left: 10mm; width: auto; }
        .identitas td { padding: 0.6mm 0; }
        .identitas .label { width: 42mm; }
        .identitas .titik { width: 5mm; }

        h2.bagian { font-size: 12pt; margin: 5mm 0 2.5mm; }
        /* Tabel capaian sedikit melebar ke luar margin, seperti di template. */
        table.capaian { margin: 1mm 0 0 -7.8mm; width: 185.5mm; }
        table.capaian th { background: #ccc0d9; border: 0.75pt solid #000; padding: 1.6mm 2mm; font-size: 12pt; }
        table.capaian td { border: 0.75pt solid #000; padding: 1.4mm 2mm; vertical-align: middle; }
        table.capaian .no { width: 13mm; text-align: center; }
        table.capaian .tingkat { width: 38mm; text-align: center; color: #215868; }
        table.capaian .umum td { font-weight: bold; font-style: italic; padding: 2mm; }
        tr { page-break-inside: avoid; }

        .banner { background: #47aac4; color: #fff; font-weight: bold; text-align: center; padding: 2.5mm 0; border: 0.75pt solid #47aac4; border-radius: 4pt; margin: 0 12mm 5mm; }
        .banner-coklat { background: #994808; border-color: #001f61; }
        .kotak { border: 2pt solid #ffc000; border-radius: 16pt; padding: 7mm 8mm; text-align: justify; background: #fff; }
        .kotak p { margin: 0 0 4mm; }
        .kotak ul { margin: 0; padding-left: 6mm; }
        .kotak li { margin-bottom: 2mm; }
        .aspek { font-weight: bold; margin: 0 0 1.5mm; }
        .predikat { font-weight: bold; }

        .refleksi-judul { text-align: center; font-weight: bold; margin: 0 0 3mm; }
        .refleksi-guru p { margin: 0 0 3mm; text-align: justify; }
        .titik-isi { border-bottom: 0.75pt dotted #666; height: 8mm; }

        .bar { background: #c2d69b; font-weight: bold; padding: 1.5mm 2mm; margin-bottom: 3mm; }
        table.presensi { margin-bottom: 7mm; }
        table.presensi th { padding: 1.8mm 2mm; text-align: center; background: #263b66; color: #fff; }
        table.presensi td { padding: 1.8mm 2mm; text-align: center; }
        table.presensi .kehadiran td { background: #f2dbdb; }
        table.presensi .perkembangan td { background: #ebf1dd; }

        table.pengesahan td { vertical-align: top; text-align: center; }
        .ruang-ttd { height: 22mm; }

        /* Halaman lampiran: tepat satu halaman penuh dengan latar sendiri (gambar sudah memuat judul), isi di dalam panel putih. */
        .lampiran-halaman { margin: -20mm 0 0 -25.4mm; width: 210mm; height: 296mm; padding: 31mm 27mm 0 27mm; }
        @unless ($tanpaLatar)
        .lampiran-halaman { background-image: url('{{ $latarDokumentasi }}'); background-size: 210mm 296mm; background-repeat: no-repeat; }
        @endunless
        .judul-lampiran { width: 161mm; margin: -14mm 0 6mm; text-align: center; font-weight: bold; font-size: 14pt; }
        table.lampiran { width: 156mm; }
        table.lampiran th { background: #fff; border: 0.75pt solid #444; padding: 1.5mm 2mm; font-size: 12pt; }
        table.lampiran td { border: 0.75pt solid #444; padding: 1.5mm 2mm; vertical-align: top; }
        table.lampiran .no { width: 10mm; text-align: center; }
        table.lampiran .dimensi { width: 66mm; }
        table.lampiran .nama-dimensi { margin-bottom: 1.5mm; }
        .kotak-foto { width: 56mm; height: 42mm; border: 0.5pt solid #ccc; text-align: center; }
        .kotak-foto img { display: block; margin: 0 auto; }
        table.lampiran .capaian-teks { font-size: 10pt; }
    </style>
</head>
<body>
    @unless ($tanpaLatar)
        <img class="latar-halaman" src="{{ $latarRapor }}" alt="">
    @endunless

    {{-- Kepala rapor --}}
    <table class="kepala">
        <tr>
            @if ($isi['sekolah']['logo'])
                <td class="logo"><img src="{{ $isi['sekolah']['logo'] }}" alt=""></td>
            @endif
            <td class="judul">
                LAPORAN CAPAIAN PEMBELAJARAN ANAK<br>
                {{ mb_strtoupper($isi['sekolah']['nama']) }}<br>
                TAHUN PELAJARAN {{ $isi['tahun_pelajaran'] }}
            </td>
        </tr>
    </table>
    <div class="garis"></div>

    <table class="identitas">
        <tr><td class="label">Nama Siswa</td><td class="titik">:</td><td>{{ $isi['murid']['nama'] }}</td></tr>
        <tr><td class="label">Tahun Pelajaran</td><td class="titik">:</td><td>{{ $isi['tahun_pelajaran'] }}</td></tr>
        <tr><td class="label">Semester</td><td class="titik">:</td><td>{{ $isi['semester'] }}</td></tr>
        <tr><td class="label">Kelompok/kelas</td><td class="titik">:</td><td>{{ $isi['kelompok'] }}</td></tr>
        <tr><td class="label">Fase</td><td class="titik">:</td><td>{{ mb_strtoupper($isi['fase']) }}</td></tr>
    </table>

    {{-- Bagian A, B, dan C --}}
    @foreach ($isi['bagian'] as $urutan => $bagian)
        <div @class(['halaman-baru' => $urutan > 0])>
            <h2 class="bagian">{{ $bagian['kode'] }}. {{ $bagian['judul'] }}</h2>
            <table class="capaian">
                <thead>
                    <tr>
                        <th class="no">NO</th>
                        <th>{{ $bagian['judul_tabel'] }}</th>
                        <th class="tingkat" style="color: #1a1a1a;">TINGKAT KETERCAPAIAN</th>
                    </tr>
                </thead>
                <tbody>
                    <tr class="umum"><td colspan="3">{{ $bagian['kalimat_umum'] }}</td></tr>
                    @foreach ($bagian['butir'] as $nomor => $butir)
                        <tr>
                            <td class="no">{{ $nomor + 1 }}</td>
                            <td>{{ $butir['teks'] }}</td>
                            <td class="tingkat">{{ $butir['tingkat'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endforeach

    {{-- Deskripsi kegiatan kokurikuler --}}
    <div class="halaman-baru">
        <div class="banner">DESKRIPSI KEGIATAN KOKURIKULER</div>
        <div class="kotak">
            <p>{{ $isi['kokurikuler']['uraian'] }}</p>
            <ul>
                @foreach ($baris($isi['kokurikuler']['capaian']) as $kalimat)
                    <li>{{ $kalimat }}</li>
                @endforeach
            </ul>
        </div>
    </div>

    {{-- Deskripsi penilaian Panca Cinta --}}
    <div class="halaman-baru">
        <div class="banner">DESKRIPSI PENILAIAN PANCA CINTA</div>
        <div class="kotak">
            @foreach ($isi['panca_cinta'] as $nomor => $aspek)
                <div class="aspek">{{ $nomor + 1 }}. {{ $aspek['aspek'] }}</div>
                <ul style="margin-bottom: 4mm;">
                    <li><span class="predikat">Capaian {{ $aspek['predikat'] }}.</span> {{ $aspek['deskripsi'] }}</li>
                </ul>
            @endforeach
        </div>
    </div>

    {{-- Refleksi guru dan orang tua --}}
    <div class="halaman-baru">
        <div class="banner banner-coklat">REFLEKSI GURU</div>
        <div class="kotak refleksi-guru">
            @foreach ($baris($isi['refleksi_guru']) as $kalimat)
                <p>{{ $kalimat }}</p>
            @endforeach
        </div>

        <div class="banner banner-coklat" style="margin-top: 8mm;">REFLEKSI ORANG TUA</div>
        @for ($i = 0; $i < 9; $i++)
            <div class="titik-isi"></div>
        @endfor
    </div>

    {{-- Presensi dan DDTK, lalu pengesahan --}}
    <div class="halaman-baru">
        <div class="bar">PRESENSI DAN DDTK</div>
        <table class="presensi">
            <thead>
                <tr><th style="width: 14mm;">NO</th><th>KEHADIRAN</th><th style="width: 40mm;">KET</th></tr>
            </thead>
            <tbody>
                <tr class="kehadiran"><td>1.</td><td>Sakit</td><td>{{ $isi['kehadiran']['sakit'] }}</td></tr>
                <tr class="kehadiran"><td>2.</td><td>Izin</td><td>{{ $isi['kehadiran']['izin'] }}</td></tr>
                <tr class="kehadiran"><td>3.</td><td>Tanpa Keterangan</td><td>{{ $isi['kehadiran']['tanpa_keterangan'] }}</td></tr>
            </tbody>
        </table>

        <table class="presensi">
            <thead>
                <tr><th style="width: 14mm;">NO</th><th>PERKEMBANGAN</th><th style="width: 40mm;">PENGUKURAN</th></tr>
            </thead>
            <tbody>
                <tr class="perkembangan"><td>1</td><td>Tinggi Badan / Menurut Umur</td><td>{{ $isi['pengukuran']['tb'] }}</td></tr>
                <tr><td>2</td><td>Berat Badan / Menurut Umur</td><td>{{ $isi['pengukuran']['bb'] }}</td></tr>
                <tr class="perkembangan"><td>3</td><td>Lingkar Kepala</td><td>{{ $isi['pengukuran']['lk'] }}</td></tr>
            </tbody>
        </table>

        <table class="pengesahan" style="margin-top: 12mm;">
            <tr>
                <td style="padding-top: 7mm;">Orang Tua/Wali Murid</td>
                <td>
                    {{ $isi['pengesahan']['tempat'] }}, {{ $tanggal }}<br>
                    Wali kelas
                </td>
            </tr>
            <tr>
                <td class="ruang-ttd" style="vertical-align: bottom;">...........................................</td>
                <td class="ruang-ttd" style="vertical-align: bottom;">{{ $isi['pengesahan']['wali_kelas'] }}</td>
            </tr>
        </table>
        <table class="pengesahan" style="margin-top: 8mm;">
            <tr><td>Mengetahui<br>Kepala {{ $isi['sekolah']['nama'] }}</td></tr>
            <tr><td class="ruang-ttd" style="vertical-align: bottom;">{{ $isi['pengesahan']['kepala_ra'] }}</td></tr>
        </table>
        {{-- Hanya di unduhan wali (spec 7.7): berkas digital tidak memuat tanda tangan dan stempel. --}}
        @isset($isi['catatan_salinan'])
            <p style="margin-top: 6mm; font-size: 9pt; font-style: italic; text-align: center; color: #444;">{{ $isi['catatan_salinan'] }}</p>
        @endisset
    </div>

    {{-- Lampiran dokumentasi kegiatan 8 dimensi profil lulusan: 4 dimensi per halaman, foto di kotak tetap --}}
    @foreach (array_chunk($isi['lampiran'], 4, true) as $halaman => $kelompok)
        <div class="halaman-baru lampiran-halaman">
            @if ($tanpaLatar)
                <div class="judul-lampiran">DOKUMENTASI KEGIATAN PEMBELAJARAN</div>
            @endif
            <table class="lampiran">
                <thead>
                    <tr><th class="no" style="width: 8mm;">NO</th><th class="dimensi" style="width: 60mm;">Dokumentasi Kegiatan Pembelajaran</th><th style="width: 72mm;">Capaian Pembelajaran</th></tr>
                </thead>
                <tbody>
                    @foreach ($kelompok as $nomor => $dimensi)
                        @php
                            $foto = $dimensi['foto'];
                            [$lebarFoto, $tinggiFoto] = $foto ? KotakFoto::ukuran($foto['lebar'], $foto['tinggi'], $kotakLebar, $kotakTinggi) : [0, 0];
                        @endphp
                        <tr>
                            <td class="no">{{ $nomor + 1 }}</td>
                            <td class="dimensi">
                                <div class="nama-dimensi">{{ $dimensi['dimensi'] }}</div>
                                <div class="kotak-foto">
                                    @if ($foto)
                                        <img src="{{ $foto['uri'] }}" alt="" style="width: {{ $lebarFoto }}mm; height: {{ $tinggiFoto }}mm; margin-top: {{ round((42 - $tinggiFoto) / 2, 2) }}mm;">
                                    @endif
                                </div>
                            </td>
                            <td class="capaian-teks">{{ $dimensi['capaian'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endforeach
</body>
</html>
