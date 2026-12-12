{{-- PDF surat keluar (alur 11, arsi 6; spec 8.4): kop dan blok tanda tangan dibuat sistem, isinya dari editor. --}}
@php
    $huruf = fn (string $berkas): string => str_replace('\\', '/', resource_path('fonts/arimo/'.$berkas));
    $kop = $surat['kop'];
    $penanda = $surat['penanda'];
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $surat['judul'] }}</title>
    <style>
        @empty($web)
        @font-face { font-family: 'Arimo'; font-style: normal; font-weight: normal; src: url('{{ $huruf('Arimo-Regular.ttf') }}') format('truetype'); }
        @font-face { font-family: 'Arimo'; font-style: normal; font-weight: bold; src: url('{{ $huruf('Arimo-Bold.ttf') }}') format('truetype'); }
        @font-face { font-family: 'Arimo'; font-style: italic; font-weight: normal; src: url('{{ $huruf('Arimo-Italic.ttf') }}') format('truetype'); }
        @font-face { font-family: 'Arimo'; font-style: italic; font-weight: bold; src: url('{{ $huruf('Arimo-BoldItalic.ttf') }}') format('truetype'); }
        @endempty
        @page { margin: 15mm 20mm 20mm; }
        body { font-family: 'Arimo', sans-serif; font-size: 11.5pt; line-height: 1.35; color: #111; margin: 0; }
        table.kop { width: 100%; border-collapse: collapse; }
        .kop td { vertical-align: middle; text-align: center; }
        .kop .logo { width: 26mm; text-align: left; }
        .kop .logo img { width: 23mm; }
        .kop .yayasan { font-size: 12pt; font-weight: bold; text-transform: uppercase; }
        .kop .sekolah { font-size: 17pt; font-weight: bold; text-transform: uppercase; }
        .kop .kecil { font-size: 9pt; }
        .garis { border-top: 2.2pt solid #000; border-bottom: 0.6pt solid #000; height: 1.2pt; margin: 2mm 0 5mm; }
        .isi p { margin: 0 0 2.5mm; }
        .isi ul, .isi ol { margin: 0 0 2.5mm; padding-left: 7mm; }
        .isi table { border-collapse: collapse; margin: 0 0 3mm; }
        .isi td, .isi th { vertical-align: top; padding: 0.4mm 2.5mm 0.4mm 0; text-align: left; }
        .isi td p, .isi th p { margin: 0; }
        .isi td.kolom-label { width: 48mm; }
        .isi table.bergaris { width: 100%; }
        .isi table.bergaris td, .isi table.bergaris th { border: 0.6pt solid #000; padding: 1mm 2mm; }
        table.ttd { width: 100%; border-collapse: collapse; margin-top: 6mm; page-break-inside: avoid; }
        .ttd td { vertical-align: top; }
        .ruang { position: relative; height: 28mm; }
        .ruang .tanda { position: absolute; left: 6mm; top: 3mm; height: 22mm; }
        .ruang .stempel { position: absolute; left: -12mm; top: 1mm; height: 26mm; }
        .cap { position: fixed; top: 38%; left: 0; width: 100%; text-align: center; font-size: 72pt; font-weight: bold; color: #d9d9d9; transform: rotate(-30deg); z-index: -1; }
        @isset($web)
            /* Panel Pratinjau di peramban: lembar putih selebar kertas dengan margin yang sama dengan PDF. */
            html { background: #fff; overflow: hidden; }
            body { font-family: 'Arimo', Arial, sans-serif; box-sizing: border-box; width: {{ $web['lebar'] }}mm; min-height: {{ $web['tinggi'] }}mm; padding: 15mm 20mm 20mm; }
        @endisset
    </style>
</head>
<body>
    @if ($surat['cap'])
        <div class="cap">{{ $surat['cap'] }}</div>
    @endif

    <table class="kop">
        <tr>
            <td class="logo">@if ($kop['logo'])<img src="{{ $kop['logo'] }}" alt="">@endif</td>
            <td>
                @if ($kop['yayasan'] !== '')<div class="yayasan">{{ $kop['yayasan'] }}</div>@endif
                <div class="sekolah">{{ $kop['sekolah'] }}</div>
                @foreach (['identitas', 'alamat', 'kontak'] as $baris)
                    @if ($kop[$baris] !== '')<div class="kecil">{{ $kop[$baris] }}</div>@endif
                @endforeach
            </td>
            <td class="logo" style="width: 8mm;"></td>
        </tr>
    </table>
    <div class="garis"></div>

    <div class="isi">{!! $surat['isi'] !!}</div>

    <table class="ttd">
        <tr>
            <td style="width: 55%;"></td>
            <td>
                <div>{{ $kop['kota'] !== '' ? $kop['kota'].', ' : '' }}{{ $surat['tanggal'] }}</div>
                <div>{{ $penanda['jabatan'] ?? 'Kepala RA' }},</div>
                <div class="ruang">
                    @if ($surat['stempel'])<img class="stempel" src="{{ $surat['stempel'] }}" alt="">@endif
                    @if ($surat['tanda_tangan'])<img class="tanda" src="{{ $surat['tanda_tangan'] }}" alt="">@endif
                </div>
                <div>{{ $penanda['nama'] ?? '(penanda tangan belum dipilih)' }}</div>
            </td>
        </tr>
    </table>
</body>
</html>
