{{-- PDF rapor hafalan (alur 9, Rapor hafalan; spec 7.8): A4 tegak untuk dompdf, mengikuti susunan lembar yang dipakai sekolah. --}}
@php
    use App\Enums\Rapor\TingkatCapaian;
    use Carbon\CarbonImmutable;

    $huruf = fn (string $berkas): string => str_replace('\\', '/', resource_path('fonts/'.$berkas));
    // Pratinjau draf dapat belum punya tanggal pembagian rapor.
    $tanggal = $isi['pengesahan']['tanggal'] === null ? '....................' : CarbonImmutable::parse($isi['pengesahan']['tanggal'])->locale('id')->translatedFormat('j F Y');
    $baris = array_values(array_filter(array_map('trim', preg_split('/\R/', $isi['catatan']) ?: [])));
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rapor Hafalan {{ $isi['murid']['nama'] }}</title>
    <style>
        @font-face { font-family: 'Arimo'; font-style: normal; font-weight: normal; src: url('{{ $huruf('arimo/Arimo-Regular.ttf') }}') format('truetype'); }
        @font-face { font-family: 'Arimo'; font-style: normal; font-weight: bold; src: url('{{ $huruf('arimo/Arimo-Bold.ttf') }}') format('truetype'); }
        @font-face { font-family: 'Arimo'; font-style: italic; font-weight: normal; src: url('{{ $huruf('arimo/Arimo-Italic.ttf') }}') format('truetype'); }
        @page { margin: 12mm 18mm; }
        body { font-family: 'Arimo', sans-serif; font-size: 10.5pt; line-height: 1.15; color: #000; margin: 0; }
        table { width: 100%; border-collapse: collapse; }
        tr { page-break-inside: avoid; }
        .kepala td { vertical-align: middle; text-align: center; }
        .kepala .logo { width: 26mm; }
        .kepala img { max-width: 22mm; max-height: 22mm; }
        .kepala .judul { font-size: 14pt; font-weight: bold; line-height: 1.35; }
        .garis { border-bottom: 1.5pt solid #000; margin: 3mm 0 4mm; }
        .identitas { width: auto; margin-bottom: 4mm; }
        .identitas td { padding: 0.5mm 0; }
        .identitas .label { width: 28mm; }
        .identitas .titik { width: 4mm; }
        table.nilai th, table.nilai td { border: 0.75pt solid #000; padding: 0.35mm 2mm; }
        table.nilai th { text-align: center; font-weight: bold; }
        table.nilai .no { width: 11mm; text-align: center; }
        table.nilai .tingkat { width: 13mm; text-align: center; font-family: 'DejaVu Sans', sans-serif; font-size: 9pt; line-height: 1; }
        table.nilai th.tingkat { font-family: 'Arimo', sans-serif; }
        table.nilai .bagian td { font-weight: bold; background: #e8eef7; }
        .catatan { border: 1.5pt solid #000; border-radius: 6pt; padding: 3mm 4mm; margin-top: 5mm; text-align: justify; page-break-inside: avoid; }
        .catatan p { margin: 0 0 2mm; }
        .catatan .judul { font-weight: bold; }
        .pengesahan { margin-top: 7mm; page-break-inside: avoid; }
        .pengesahan td { vertical-align: top; text-align: center; width: 50%; }
        .ruang-ttd { height: 22mm; }
        .salinan { margin-top: 6mm; font-size: 9pt; font-style: italic; color: #444; text-align: center; }
    </style>
</head>
<body>
    <table class="kepala">
        <tr>
            <td class="logo">@if ($isi['sekolah']['logo'])<img src="{{ $isi['sekolah']['logo'] }}" alt="">@endif</td>
            <td class="judul">
                Rapor Hafalan Anak<br>
                {{ $isi['sekolah']['nama'] }}<br>
                Tahun Pelajaran {{ $isi['tahun_pelajaran'] }}
            </td>
            <td class="logo">@if ($isi['sekolah']['logo_qiroati'] ?? null)<img src="{{ $isi['sekolah']['logo_qiroati'] }}" alt="">@endif</td>
        </tr>
    </table>
    <div class="garis"></div>

    <table class="identitas">
        <tr><td class="label">Semester</td><td class="titik">:</td><td>{{ $isi['semester'] }}</td></tr>
        <tr><td class="label">Nama</td><td class="titik">:</td><td>{{ $isi['murid']['nama'] }}</td></tr>
        <tr><td class="label">NIS</td><td class="titik">:</td><td>{{ $isi['murid']['nis'] ?: '-' }}</td></tr>
        <tr><td class="label">NISN</td><td class="titik">:</td><td>{{ $isi['murid']['nisn'] ?: '-' }}</td></tr>
        <tr><td class="label">Kelompok</td><td class="titik">:</td><td>{{ $isi['kelompok'] }} / {{ $isi['kelas'] }}</td></tr>
    </table>

    <table class="nilai">
        <thead>
            <tr>
                <th class="no" rowspan="2">No</th>
                <th rowspan="2">MATERI HAFALAN</th>
                <th colspan="4">Penilaian</th>
            </tr>
            <tr>
                @foreach (TingkatCapaian::cases() as $tingkat)
                    <th class="tingkat">{{ $tingkat->singkatan() }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($isi['bagian'] as $bagian)
                <tr class="bagian"><td class="no">{{ $bagian['kode'] }}</td><td colspan="5">{{ $bagian['nama'] }}</td></tr>
                @foreach ($bagian['butir'] as $nomor => $butir)
                    <tr>
                        <td class="no">{{ $nomor + 1 }}</td>
                        <td>{{ $butir['teks'] }}</td>
                        @foreach (TingkatCapaian::cases() as $tingkat)
                            <td class="tingkat">{{ $butir['tingkat'] === $tingkat->value ? '✓' : '' }}</td>
                        @endforeach
                    </tr>
                @endforeach
            @endforeach
            {{-- Qiraati selalu bagian sesudah bagian terakhir. --}}
            <tr class="bagian"><td class="no">{{ chr(ord('A') + count($isi['bagian'])) }}</td><td colspan="5">Qiraati</td></tr>
            <tr><td class="no"></td><td colspan="5">{{ $isi['qiraati'] }}</td></tr>
        </tbody>
    </table>

    <div class="catatan">
        <p class="judul">Catatan Guru</p>
        @foreach ($baris as $kalimat)
            <p>{{ $kalimat }}</p>
        @endforeach
    </div>

    <table class="pengesahan">
        <tr>
            <td>
                <br>Mengetahui,<br>Kepala RA
                <div class="ruang-ttd"></div>
                {{ $isi['pengesahan']['kepala_ra'] }}
            </td>
            <td>
                {{ $isi['pengesahan']['tempat'] }}, {{ $tanggal }}<br><br>Guru Qiraati
                <div class="ruang-ttd"></div>
                {{ $isi['pengesahan']['guru_qiraati'] }}
            </td>
        </tr>
    </table>

    @isset($isi['catatan_salinan'])
        <p class="salinan">{{ $isi['catatan_salinan'] }}</p>
    @endisset
</body>
</html>
