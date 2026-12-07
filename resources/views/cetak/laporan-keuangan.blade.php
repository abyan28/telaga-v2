{{-- Laporan keuangan PDF A4 tegak untuk dompdf (spec 5.3): kop sekolah, judul, saringan, lalu setiap bagian bertabel. --}}
@php
    use App\Enums\Sistem\KunciPengaturan;
    use App\Support\Rupiah;
    use Illuminate\Support\Facades\Storage;

    $pengaturan = app(\App\Support\Pengaturan::class);
    $huruf = fn (string $berkas): string => str_replace('\\', '/', resource_path('fonts/arimo/'.$berkas));

    $lokasiLogo = $pengaturan->ambil(KunciPengaturan::Logo);
    $berkasLogo = is_string($lokasiLogo) && $lokasiLogo !== '' && Storage::disk('public')->exists($lokasiLogo)
        ? Storage::disk('public')->path($lokasiLogo)
        : public_path('images/logo-ra.png');
    $logo = is_file($berkasLogo) ? 'data:'.(mime_content_type($berkasLogo) ?: 'image/png').';base64,'.base64_encode((string) file_get_contents($berkasLogo)) : null;
    $alamat = $pengaturan->ambil(KunciPengaturan::Alamat);

    $sel = function (mixed $nilai, string $jenis): string {
        if ($nilai === null || $nilai === '') {
            return '';
        }

        return match ($jenis) {
            'rupiah' => Rupiah::format((int) $nilai),
            'angka' => number_format((int) $nilai, 0, ',', '.'),
            'tanggal' => $nilai instanceof \Carbon\CarbonInterface ? $nilai->format('d/m/Y') : (string) $nilai,
            default => (string) $nilai,
        };
    };
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $laporan['judul'] }}</title>
    <style>
        @font-face { font-family: 'Arimo'; font-style: normal; font-weight: normal; src: url('{{ $huruf('Arimo-Regular.ttf') }}') format('truetype'); }
        @font-face { font-family: 'Arimo'; font-style: normal; font-weight: bold; src: url('{{ $huruf('Arimo-Bold.ttf') }}') format('truetype'); }
        @page { margin: 34mm 14mm 16mm; }
        * { box-sizing: border-box; }
        body { font-family: 'Arimo', sans-serif; font-size: 9pt; color: #1a1a1a; margin: 0; }
        table { width: 100%; border-collapse: collapse; }
        header { position: fixed; top: -26mm; left: 0; right: 0; }
        .kop td { vertical-align: middle; }
        .kop .logo { width: 17mm; }
        .kop .logo img { width: 15mm; height: 15mm; }
        .kop .sekolah { font-size: 14pt; font-weight: bold; }
        .kop .alamat { font-size: 8pt; color: #444; }
        .garis { border-bottom: 1.5pt solid #1f5c46; margin-top: 2mm; }
        .garis-tipis { border-bottom: 0.5pt solid #1f5c46; margin-top: 0.6mm; }
        footer { position: fixed; bottom: -10mm; left: 0; right: 0; font-size: 7.5pt; color: #666; }
        .judul { text-align: center; margin: 0 0 4mm; }
        .judul .kata { font-size: 13pt; font-weight: bold; letter-spacing: 1.5pt; color: #1f5c46; text-transform: uppercase; }
        .judul .sub { font-size: 9pt; color: #333; margin-top: 1mm; }
        h2 { font-size: 10pt; color: #17473a; margin: 5mm 0 1.5mm; }
        .daftar th { font-size: 8pt; text-align: left; background: #e3eee9; color: #17473a; border: 0.6pt solid #9bb5a9; padding: 1.6mm 1.8mm; }
        .daftar td { border: 0.6pt solid #b8cbc2; padding: 1.6mm 1.8mm; vertical-align: top; }
        .daftar tr { page-break-inside: avoid; }
        .daftar .angka { text-align: right; white-space: nowrap; }
        .daftar tfoot td { font-weight: bold; background: #e3eee9; border-top: 1pt solid #1f5c46; }
        .kosong { color: #555; padding: 2mm 0; }
    </style>
</head>
<body>
    <header>
        <table class="kop">
            <tr>
                @if ($logo)
                    <td class="logo"><img src="{{ $logo }}" alt=""></td>
                @endif
                <td>
                    <div class="sekolah">{{ $pengaturan->namaSekolah() }}</div>
                    @if ($alamat)<div class="alamat">{{ $alamat }}</div>@endif
                </td>
            </tr>
        </table>
        <div class="garis"></div>
        <div class="garis-tipis"></div>
    </header>

    <footer>Dicetak dari {{ $pengaturan->namaAplikasi() }} pada {{ now()->format('d/m/Y H:i') }}</footer>

    <div class="judul">
        <div class="kata">{{ $laporan['judul'] }}</div>
        @foreach ($laporan['saringan'] as $baris)
            <div class="sub">{{ $baris }}</div>
        @endforeach
    </div>

    @foreach ($laporan['bagian'] as $bagian)
        <h2>{{ $bagian['judul'] }}</h2>
        @if ($bagian['baris'] === [])
            <p class="kosong">Tidak ada data.</p>
        @endif
        @if ($bagian['baris'] !== [] || $bagian['jumlah'] !== null)
            <table class="daftar">
                <thead>
                    <tr>
                        @foreach ($bagian['kolom'] as $i => $kolom)
                            <th @if ($bagian['jenis'][$i] !== 'teks' && $bagian['jenis'][$i] !== 'tanggal') class="angka" style="text-align: right;" @endif>{{ $kolom }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($bagian['baris'] as $baris)
                        <tr>
                            @foreach ($baris as $i => $nilai)
                                <td @if ($bagian['jenis'][$i] === 'rupiah' || $bagian['jenis'][$i] === 'angka') class="angka" @endif>{{ $sel($nilai, $bagian['jenis'][$i]) }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
                @if ($bagian['jumlah'] !== null)
                    <tfoot>
                        <tr>
                            @foreach ($bagian['jumlah'] as $i => $nilai)
                                <td @if ($bagian['jenis'][$i] === 'rupiah' || $bagian['jenis'][$i] === 'angka') class="angka" @endif>{{ $sel($nilai, $bagian['jenis'][$i]) }}</td>
                            @endforeach
                        </tr>
                    </tfoot>
                @endif
            </table>
        @endif
    @endforeach
</body>
</html>
