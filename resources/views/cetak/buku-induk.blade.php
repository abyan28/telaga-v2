{{-- Lembar buku induk dua halaman (alur 9, Buku induk; spec 7.9), mengikuti susunan lembar sekolah. --}}
@php
    use App\Models\Rapor\PemeriksaanKesehatan;

    // Isian kosong dicetak sebagai garis titik-titik agar dapat ditulis tangan.
    $tulis = fn (?string $teks): string => filled($teks) ? e($teks) : '&nbsp;';
    $pilih = fn (array $daftar, string $terpilih): string => implode(' / ', array_map(
        fn (string $kunci, string $label): string => $kunci === $terpilih ? '<span class="pilih">'.e($label).'</span>' : e($label),
        array_keys($daftar), $daftar,
    ));
    $kolom = ['A.ganjil', 'A.genap', 'B.ganjil', 'B.genap'];
    // Lembar Biodata (Task 14.21) memakai tata letak yang sama, tanpa nomor urut dan dengan judul Biodata.
    $biodata = (bool) ($isi['biodata'] ?? false);
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $biodata ? 'Biodata' : 'Buku Induk' }} {{ $isi['nama'] }}</title>
    <style>
        @page { margin: 11mm 14mm 9mm 16mm; }
        body { font-family: Arimo, Helvetica, sans-serif; font-size: 9pt; color: #000; line-height: 1.1; }
        table { border-collapse: collapse; width: 100%; }
        h1 { font-size: 11.5pt; margin: 0; text-align: center; }
        h2 { font-size: 9.5pt; margin: 1.4mm 0 0.4mm; }
        table.baris td { vertical-align: bottom; padding: 0.2mm 0; }
        td.no { width: 7mm; }
        td.label { width: 60mm; }
        tr.anak td.label { padding-left: 5mm; width: 55mm; }
        td.titik { width: 3mm; }
        td.nilai { border-bottom: 0.6pt dotted #000; }
        .pilih { border: 0.8pt solid #000; padding: 0 1.2mm; }
        table.kotak td { border: 0.7pt solid #000; text-align: center; height: 5mm; font-size: 9.5pt; }
        td.no-urut { border: 0.8pt solid #000; width: 26mm; text-align: center; font-weight: bold; }
        .isian { width: 143mm; }
        .kolom-foto { position: absolute; top: 36mm; right: 0; width: 30mm; }
        .foto { width: 30mm; height: 38mm; border: 0.6pt solid #000; text-align: center; margin-bottom: 3mm; overflow: hidden; }
        .foto img { width: 30mm; max-height: 38mm; }
        .foto div { padding-top: 11mm; }
        table.sehat th, table.sehat td { border: 0.7pt solid #000; text-align: center; padding: 0.8mm 0.5mm; font-size: 8.5pt; }
        table.sehat td.uraian { text-align: left; padding-left: 1.5mm; }
        /* Lebar tetap agar catatan panjang tidak melebarkan kolom semesternya. */
        table.sehat div.catatan { width: 27mm; margin: 0 auto; word-wrap: break-word; }
        .halaman-baru { page-break-before: always; }
        .garis-titik { border-bottom: 0.6pt dotted #000; height: 7mm; }
    </style>
</head>
<body>
    <table>
        <tr>
            <td style="vertical-align: top;"><h1>{{ $biodata ? 'LEMBAR BIODATA' : 'LEMBAR BUKU INDUK' }} PESERTA DIDIK RAUDHATUL ATHFAL (RA)</h1><div style="text-align: center;">{{ $isi['sekolah'] }}</div></td>
            @unless ($biodata)
                <td class="no-urut">NO. URUT<br><span style="font-size: 14pt;">{{ $isi['nomor_urut'] }}</span></td>
            @endunless
        </tr>
    </table>

    <table style="margin-top: 2mm;">
        <tr>
            <td style="width: 122mm; vertical-align: top;">
                <table>
                    <tr>
                        <td style="width: 46mm;">NOMOR INDUK PESERTA DIDIK</td>
                        <td><table class="kotak"><tr>
                            @foreach ($isi['nis'] === '' ? [''] : str_split($isi['nis']) as $angka)
                                <td>{{ $angka }}</td>
                            @endforeach
                        </tr></table></td>
                    </tr>
                    <tr><td>KELOMPOK</td><td><table class="kotak"><tr><td style="width: 20%;">{{ $isi['kelompok'] }}</td><td>{{ $isi['kelas'] }}</td></tr></table></td></tr>
                    <tr><td>TAHUN PELAJARAN</td><td><table class="kotak"><tr><td>{{ $isi['tahun_pelajaran'] }}</td></tr></table></td></tr>
                </table>
            </td>
            <td style="vertical-align: top; padding-left: 3mm; font-size: 8pt;">
                <table class="baris">
                    <tr><td>KODE KECAMATAN</td><td class="titik">:</td><td class="nilai" style="width: 16mm;">&nbsp;</td></tr>
                    <tr><td>KODE KAB / KOTA</td><td class="titik">:</td><td class="nilai">{!! $tulis($isi['kode_kabupaten']) !!}</td></tr>
                    <tr><td>KODE PROVINSI</td><td class="titik">:</td><td class="nilai">{!! $tulis($isi['kode_provinsi']) !!}</td></tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="kolom-foto">
        <div class="foto">@if ($isi['foto'])<img src="{{ $isi['foto'] }}" alt="">@else<div>Foto<br>3 x 4</div>@endif</div>
    </div>

    <div class="isian">
                <h2>A. KETERANGAN PESERTA DIDIK</h2>
                <table class="baris">
                    <tr><td class="no">1.</td><td class="label">Nama Peserta Didik</td><td></td><td></td></tr>
                    <tr class="anak"><td></td><td class="label">a. Lengkap</td><td class="titik">:</td><td class="nilai">{!! $tulis($isi['nama']) !!}</td></tr>
                    <tr class="anak"><td></td><td class="label">b. Panggilan</td><td class="titik">:</td><td class="nilai">{!! $tulis($isi['panggilan']) !!}</td></tr>
                    <tr><td class="no">2.</td><td class="label">Tempat Tanggal Lahir</td><td></td><td></td></tr>
                    <tr class="anak"><td></td><td class="label">a. Tempat</td><td class="titik">:</td><td class="nilai">{!! $tulis($isi['tempat_lahir']) !!}</td></tr>
                    <tr class="anak"><td></td><td class="label">b. Tanggal</td><td class="titik">:</td><td class="nilai">{!! $tulis($isi['tanggal_lahir']) !!}</td></tr>
                    <tr><td class="no">3.</td><td class="label">Jenis Kelamin</td><td class="titik">:</td><td>{!! $pilih(['L' => 'Laki-laki', 'P' => 'Perempuan'], $isi['jenis_kelamin']) !!}</td></tr>
                    <tr><td class="no">4.</td><td class="label">Agama</td><td class="titik">:</td><td class="nilai">{!! $tulis($isi['agama']) !!}</td></tr>
                    <tr><td class="no">5.</td><td class="label">Kewarganegaraan</td><td class="titik">:</td><td>{!! $pilih(['wni' => 'WNI', 'wna' => 'WNA', 'keturunan' => 'Keturunan'], $isi['kewarganegaraan']) !!}</td></tr>
                    <tr><td class="no">6.</td><td class="label">Jumlah Saudara</td><td></td><td></td></tr>
                    <tr class="anak"><td></td><td class="label">a. Kandung</td><td class="titik">:</td><td class="nilai">{!! $tulis($isi['saudara_kandung']) !!}</td></tr>
                    <tr class="anak"><td></td><td class="label">b. Tiri</td><td class="titik">:</td><td class="nilai">{!! $tulis($isi['saudara_tiri']) !!}</td></tr>
                    <tr class="anak"><td></td><td class="label">c. Angkat</td><td class="titik">:</td><td class="nilai">{!! $tulis($isi['saudara_angkat']) !!}</td></tr>
                    <tr class="anak"><td></td><td class="label">d. Yatim / Piatu / YP</td><td class="titik">:</td><td class="nilai">{{ $isi['yatim_piatu'] }}</td></tr>
                    <tr><td class="no">7.</td><td class="label">Bahasa sehari-hari di rumah</td><td class="titik">:</td><td class="nilai">{!! $tulis($isi['bahasa']) !!}</td></tr>
                    <tr><td class="no">8.</td><td class="label">Golongan darah</td><td class="titik">:</td><td>{!! $pilih(['A' => 'A', 'B' => 'B', 'O' => 'O', 'AB' => 'AB'], $isi['golongan_darah']) !!}</td></tr>
                    <tr><td class="no">9.</td><td class="label">Imunisasi yang pernah diterima</td><td class="titik">:</td><td class="nilai">{!! $tulis($isi['imunisasi']) !!}</td></tr>
                    <tr><td class="no">10.</td><td class="label">Ciri-ciri khusus</td><td class="titik">:</td><td class="nilai">{!! $tulis($isi['ciri_khusus']) !!}</td></tr>
                    <tr><td class="no">11.</td><td class="label">Alamat dan Nomor Telepon</td><td class="titik">:</td><td class="nilai">{!! $tulis($isi['alamat']) !!}</td></tr>
                    <tr><td></td><td></td><td></td><td class="nilai">{!! $tulis($isi['telepon']) !!}</td></tr>
                    <tr><td class="no">12.</td><td class="label">Bertempat tinggal pada</td><td class="titik">:</td><td class="nilai">{!! $tulis($isi['tinggal_pada']) !!}</td></tr>
                    <tr><td class="no">13.</td><td class="label">Jarak tempat tinggal ke RA</td><td class="titik">:</td><td class="nilai">{!! $tulis($isi['jarak']) !!}</td></tr>
                    <tr><td class="no">14.</td><td class="label">Berangkat ke RA dengan</td><td class="titik">:</td><td class="nilai">{!! $tulis($isi['transportasi']) !!}</td></tr>
                </table>

                <h2>B. KETERANGAN ORANG TUA / WALI PESERTA DIDIK</h2>
                <table class="baris">
                    @foreach ([['15.', 'Nama orang tua kandung', 'nama'], ['16.', 'Pekerjaan orang tua', 'pekerjaan'], ['17.', 'Pendidikan terakhir', 'pendidikan']] as [$nomor, $judul, $kunci])
                        <tr><td class="no">{{ $nomor }}</td><td class="label">{{ $judul }}</td><td></td><td></td></tr>
                        <tr class="anak"><td></td><td class="label">a. Ayah</td><td class="titik">:</td><td class="nilai">{!! $tulis($isi['ayah'][$kunci]) !!}</td></tr>
                        <tr class="anak"><td></td><td class="label">b. Ibu</td><td class="titik">:</td><td class="nilai">{!! $tulis($isi['ibu'][$kunci]) !!}</td></tr>
                    @endforeach
                    <tr><td class="no">18.</td><td class="label">Wali peserta didik</td><td></td><td></td></tr>
                    <tr class="anak"><td></td><td class="label">a. Nama</td><td class="titik">:</td><td class="nilai">{!! $tulis($isi['wali']['nama']) !!}</td></tr>
                    <tr class="anak"><td></td><td class="label">b. Hubungan keluarga</td><td class="titik">:</td><td class="nilai">&nbsp;</td></tr>
                    <tr class="anak"><td></td><td class="label">c. Pekerjaan</td><td class="titik">:</td><td class="nilai">{!! $tulis($isi['wali']['pekerjaan']) !!}</td></tr>
                    <tr class="anak"><td></td><td class="label">d. Pendidikan terakhir</td><td class="titik">:</td><td class="nilai">{!! $tulis($isi['wali']['pendidikan']) !!}</td></tr>
                    <tr class="anak"><td></td><td class="label">e. Alamat</td><td class="titik">:</td><td class="nilai">&nbsp;</td></tr>
                </table>

                <h2>C. MUTASI</h2>
                <table class="baris">
                    <tr><td class="no">19.</td><td class="label">Diterima tanggal</td><td class="titik">:</td><td class="nilai">{!! $tulis($isi['diterima']) !!}</td></tr>
                    <tr><td></td><td class="label">Ditempatkan di kelompok</td><td class="titik">:</td><td class="nilai">{!! $tulis($isi['ditempatkan']) !!}</td></tr>
                    <tr><td></td><td class="label">Berasal dari RA / TK</td><td class="titik">:</td><td class="nilai">{!! $tulis($isi['asal_ra_tk']) !!}</td></tr>
                    <tr><td></td><td class="label">Meninggalkan RA tanggal</td><td class="titik">:</td><td class="nilai">{!! $tulis($isi['meninggalkan']) !!}</td></tr>
                </table>
    </div>

    <div class="halaman-baru"></div>
    <h2>20. Data Perkembangan Kesehatan</h2>
    <table class="sehat">
        <tr>
            <th rowspan="3" colspan="2" style="width: 52mm;">Keadaan Jasmani dan Kesehatan</th>
            <th colspan="6">Kelompok A</th>
            <th colspan="6">Kelompok B</th>
        </tr>
        <tr>@foreach ($kolom as $satu)<th colspan="3">Semester {{ str_ends_with($satu, 'ganjil') ? 'I' : 'II' }}</th>@endforeach</tr>
        <tr>@foreach ($kolom as $satu)<th>Baik</th><th>Cu-<br>kup</th><th>Ku-<br>rang</th>@endforeach</tr>
        @foreach (PemeriksaanKesehatan::BAGIAN as $bagian => $label)
            <tr>
                <td style="width: 6mm;">{{ $loop->iteration }}</td>
                <td class="uraian">{{ $label }}</td>
                @foreach ($kolom as $satu)
                    @foreach (['baik', 'cukup', 'kurang'] as $keadaan)
                        <td>{!! ($isi['kesehatan'][$satu][$bagian] ?? null) === $keadaan ? '<span style="font-family: DejaVu Sans;">&#10003;</span>' : '&nbsp;' !!}</td>
                    @endforeach
                @endforeach
            </tr>
        @endforeach
        @foreach (['berat' => 'Berat Badan', 'tinggi' => 'Tinggi Badan', 'catatan' => 'Catatan Khusus Pertumbuhan Badan / Jasmani'] as $bagian => $label)
            <tr>
                <td>{{ 7 + $loop->iteration }}</td>
                <td class="uraian">{{ $label }}</td>
                @foreach ($kolom as $satu)
                    <td colspan="3" @if ($bagian === 'catatan') style="height: 18mm; vertical-align: top; font-size: 7.5pt;" @endif>@if ($bagian === 'catatan')<div class="catatan">{{ $isi['kesehatan'][$satu][$bagian] ?? '' }}</div>@else{{ $isi['kesehatan'][$satu][$bagian] ?? '' }}@endif</td>
                @endforeach
            </tr>
        @endforeach
    </table>

    <h2>D. MENINGGALKAN SEKOLAH</h2>
    <table class="baris">
        <tr><td class="no">21.</td><td class="label">Tamat belajar</td><td></td><td></td></tr>
        <tr class="anak"><td></td><td class="label">a. Tamat belajar</td><td class="titik">:</td><td class="nilai">{!! $tulis($isi['tamat']['tanggal'] ?? '') !!}</td></tr>
        <tr class="anak"><td></td><td class="label">b. Tahun tamat</td><td class="titik">:</td><td class="nilai">{!! $tulis($isi['tamat']['tahun'] ?? '') !!}</td></tr>
        <tr class="anak"><td></td><td class="label">c. No. Ijazah</td><td class="titik">:</td><td class="nilai">{!! $tulis($isi['tamat']['ijazah'] ?? '') !!}</td></tr>
        <tr class="anak"><td></td><td class="label">d. Melanjutkan ke sekolah</td><td class="titik">:</td><td class="nilai">{!! $tulis($isi['tamat']['lanjutan'] ?? '') !!}</td></tr>
        <tr><td class="no">22.</td><td class="label">Pindah sekolah</td><td></td><td></td></tr>
        <tr class="anak"><td></td><td class="label">a. Dari tingkat</td><td class="titik">:</td><td class="nilai">{!! $tulis($isi['pindah']['tingkat'] ?? '') !!}</td></tr>
        <tr class="anak"><td></td><td class="label">b. Ke sekolah</td><td class="titik">:</td><td class="nilai">{!! $tulis($isi['pindah']['sekolah'] ?? '') !!}</td></tr>
        <tr class="anak"><td></td><td class="label">c. Tanggal</td><td class="titik">:</td><td class="nilai">{!! $tulis($isi['pindah']['tanggal'] ?? '') !!}</td></tr>
        <tr><td class="no">23.</td><td class="label">Keluar sekolah</td><td></td><td></td></tr>
        <tr class="anak"><td></td><td class="label">a. Tanggal</td><td class="titik">:</td><td class="nilai">{!! $tulis($isi['keluar']['tanggal'] ?? '') !!}</td></tr>
        <tr class="anak"><td></td><td class="label">b. Alasan keluar</td><td class="titik">:</td><td class="nilai">{!! $tulis($isi['keluar']['alasan'] ?? '') !!}</td></tr>
        <tr class="anak"><td></td><td class="label">c. Dari tingkat</td><td class="titik">:</td><td class="nilai">{!! $tulis($isi['keluar']['tingkat'] ?? '') !!}</td></tr>
    </table>

    <h2>E. LAIN-LAIN</h2>
    <div>Catatan yang penting :</div>
    @foreach (range(1, 4) as $garis)
        <div class="garis-titik">&nbsp;</div>
    @endforeach
</body>
</html>
