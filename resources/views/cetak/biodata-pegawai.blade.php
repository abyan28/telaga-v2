{{-- Lembar Biodata pegawai satu halaman (Task 14.21), bergaya sama dengan lembar buku induk murid. --}}
@php
    // Isian kosong dicetak sebagai garis titik-titik agar dapat ditulis tangan.
    $tulis = fn (?string $teks): string => filled($teks) ? e($teks) : '&nbsp;';
    $pilih = fn (array $daftar, string $terpilih): string => implode(' / ', array_map(
        fn (string $kunci, string $label): string => $kunci === $terpilih ? '<span class="pilih">'.e($label).'</span>' : e($label),
        array_keys($daftar), $daftar,
    ));
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Biodata {{ $isi['nama'] }}</title>
    <style>
        @page { margin: 14mm 16mm 12mm 18mm; }
        body { font-family: Arimo, Helvetica, sans-serif; font-size: 10pt; color: #000; line-height: 1.15; }
        table { border-collapse: collapse; width: 100%; }
        h1 { font-size: 12.5pt; margin: 0; text-align: center; }
        h2 { font-size: 10.5pt; margin: 4mm 0 1mm; }
        table.baris td { vertical-align: bottom; padding: 0.7mm 0; }
        td.no { width: 8mm; }
        td.label { width: 52mm; }
        td.titik { width: 3mm; }
        td.nilai { border-bottom: 0.6pt dotted #000; }
        .pilih { border: 0.8pt solid #000; padding: 0 1.2mm; }
        .kolom-foto { position: absolute; top: 24mm; right: 0; width: 30mm; }
        .foto { width: 30mm; height: 38mm; border: 0.6pt solid #000; text-align: center; overflow: hidden; }
        .foto img { width: 30mm; max-height: 38mm; }
        .foto div { padding-top: 11mm; }
        .isian { width: 140mm; }
    </style>
</head>
<body>
    <h1>LEMBAR BIODATA PEGAWAI</h1>
    <div style="text-align: center;">{{ $isi['sekolah'] }}</div>

    <div class="kolom-foto">
        <div class="foto">@if ($isi['foto'])<img src="{{ $isi['foto'] }}" alt="">@else<div>Foto<br>3 x 4</div>@endif</div>
    </div>

    <div class="isian" style="margin-top: 6mm;">
        <h2>A. IDENTITAS</h2>
        <table class="baris">
            <tr><td class="no">1.</td><td class="label">Nama Lengkap</td><td class="titik">:</td><td class="nilai">{!! $tulis($isi['nama']) !!}</td></tr>
            <tr><td class="no">2.</td><td class="label">Gelar di Belakang Nama</td><td class="titik">:</td><td class="nilai">{!! $tulis($isi['gelar']) !!}</td></tr>
            <tr><td class="no">3.</td><td class="label">Jenis Kelamin</td><td class="titik">:</td><td>{!! $pilih(['L' => 'Laki-laki', 'P' => 'Perempuan'], $isi['jenis_kelamin']) !!}</td></tr>
            <tr><td class="no">4.</td><td class="label">NIK</td><td class="titik">:</td><td class="nilai">{!! $tulis($isi['nik']) !!}</td></tr>
            <tr><td class="no">5.</td><td class="label">NUPTK</td><td class="titik">:</td><td class="nilai">{!! $tulis($isi['nuptk']) !!}</td></tr>
            <tr><td class="no">6.</td><td class="label">Tempat Lahir</td><td class="titik">:</td><td class="nilai">{!! $tulis($isi['tempat_lahir']) !!}</td></tr>
            <tr><td class="no">7.</td><td class="label">Tanggal Lahir</td><td class="titik">:</td><td class="nilai">{!! $tulis($isi['tanggal_lahir']) !!}</td></tr>
        </table>

        <h2>B. KEPEGAWAIAN</h2>
        <table class="baris">
            <tr><td class="no">8.</td><td class="label">Jabatan</td><td class="titik">:</td><td class="nilai">{!! $tulis($isi['jabatan']) !!}</td></tr>
            <tr><td class="no">9.</td><td class="label">Fungsi</td><td class="titik">:</td><td class="nilai">{!! $tulis($isi['fungsi']) !!}</td></tr>
            <tr><td class="no">10.</td><td class="label">Status Kepegawaian</td><td class="titik">:</td><td class="nilai">{!! $tulis($isi['status_kepegawaian']) !!}</td></tr>
            <tr><td class="no">11.</td><td class="label">Mulai Mengajar</td><td class="titik">:</td><td class="nilai">{!! $tulis($isi['mulai_mengajar']) !!}</td></tr>
            <tr><td class="no">12.</td><td class="label">Sertifikasi Pendidik</td><td class="titik">:</td><td class="nilai">{!! $tulis($isi['sertifikasi_pendidik']) !!}</td></tr>
            <tr><td class="no">13.</td><td class="label">Pendidikan Terakhir</td><td class="titik">:</td><td class="nilai">{!! $tulis($isi['pendidikan_terakhir']) !!}</td></tr>
            <tr><td class="no">14.</td><td class="label">Jurusan</td><td class="titik">:</td><td class="nilai">{!! $tulis($isi['jurusan']) !!}</td></tr>
        </table>

        <h2>C. ALAMAT DAN KONTAK</h2>
        <table class="baris">
            <tr><td class="no">15.</td><td class="label">Alamat</td><td class="titik">:</td><td class="nilai">{!! $tulis($isi['alamat']) !!}</td></tr>
            <tr><td class="no">16.</td><td class="label">Nomor HP</td><td class="titik">:</td><td class="nilai">{!! $tulis($isi['no_hp']) !!}</td></tr>
            <tr><td class="no">17.</td><td class="label">Email</td><td class="titik">:</td><td class="nilai">{!! $tulis($isi['email']) !!}</td></tr>
        </table>
    </div>
</body>
</html>
