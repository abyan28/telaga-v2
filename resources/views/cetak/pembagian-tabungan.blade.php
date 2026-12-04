{{-- Tanda terima pembagian tabungan akhir tahun (alur 7, Pembagian akhir tahun; spec 3.7): PDF A4 tegak untuk dompdf,
     huruf Arimo, kop seperti kuitansi. Kop dan kaki halaman diulang di setiap halaman, judul kolom tabel juga. --}}
@php
    use App\Enums\Sistem\KunciPengaturan;
    use App\Support\Rupiah;
    use Illuminate\Support\Facades\Storage;

    $huruf = fn (string $berkas): string => str_replace('\\', '/', resource_path('fonts/arimo/'.$berkas));

    $lokasiLogo = $pengaturan->ambil(KunciPengaturan::Logo);
    $berkasLogo = is_string($lokasiLogo) && $lokasiLogo !== '' && Storage::disk('public')->exists($lokasiLogo)
        ? Storage::disk('public')->path($lokasiLogo)
        : public_path('images/logo-ra.png');
    $logo = is_file($berkasLogo) ? 'data:'.(mime_content_type($berkasLogo) ?: 'image/png').';base64,'.base64_encode((string) file_get_contents($berkasLogo)) : null;

    $alamat = $pengaturan->ambil(KunciPengaturan::Alamat);
    $kota = $pengaturan->ambil(KunciPengaturan::Kota);
    $kontak = collect([
        ($t = $pengaturan->ambil(KunciPengaturan::KontakTelepon)) ? 'Telp. '.$t : null,
        ($w = $pengaturan->ambil(KunciPengaturan::KontakWhatsapp)) ? 'WA '.$w : null,
        $pengaturan->ambil(KunciPengaturan::KontakEmail) ?: null,
    ])->filter()->implode(' · ');

    $keterangan = collect([$tahunAjaran ? 'Tahun Ajaran '.$tahunAjaran : null, $judul, $waliKelas ? 'Wali Kelas: '.$waliKelas : null])->filter()->implode(' · ');
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Tanda Terima Pembagian Tabungan · {{ $judul }}</title>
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
        .judul .kata { font-size: 13pt; font-weight: bold; letter-spacing: 1.5pt; color: #1f5c46; }
        .judul .sub { font-size: 9pt; color: #333; margin-top: 1mm; }

        .daftar th { font-size: 8pt; text-align: left; background: #e3eee9; color: #17473a; border: 0.6pt solid #9bb5a9; padding: 1.6mm 1.8mm; }
        .daftar td { border: 0.6pt solid #b8cbc2; padding: 1.6mm 1.8mm; vertical-align: top; }
        .daftar tbody tr:nth-child(even) td { background: #f6f9f7; }
        .daftar tr { page-break-inside: avoid; }
        .daftar .no { text-align: center; }
        .daftar .angka { text-align: right; white-space: nowrap; }
        .daftar .rincian { font-size: 7pt; color: #555; text-align: left; white-space: normal; margin-top: 0.6mm; }
        .daftar .isi { height: 11mm; }
        .daftar tfoot td { font-weight: bold; background: #e3eee9; border-top: 1pt solid #1f5c46; }

        .ttd { margin-top: 8mm; page-break-inside: avoid; }
        .ttd td { vertical-align: top; }
        .ttd .blok { width: 62mm; text-align: center; }
        .ttd .ruang { height: 18mm; }
        .ttd .nama { font-weight: bold; text-decoration: underline; }
        .kosong { text-align: center; padding: 10mm 0; color: #555; }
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
                    @if ($kontak !== '')<div class="alamat">{{ $kontak }}</div>@endif
                </td>
            </tr>
        </table>
        <div class="garis"></div>
        <div class="garis-tipis"></div>
    </header>

    <footer>
        <table>
            <tr>
                <td>Dicetak dari {{ $pengaturan->namaAplikasi() }} pada {{ now()->format('d/m/Y H:i') }}</td>
            </tr>
        </table>
    </footer>

    <div class="judul">
        <div class="kata">TANDA TERIMA PEMBAGIAN TABUNGAN</div>
        <div class="sub">{{ $keterangan }}</div>
    </div>

    @if ($baris === [])
        <p class="kosong">Tidak ada tabungan yang perlu dibagikan.</p>
    @else
        <table class="daftar">
            <thead>
                <tr>
                    <th class="no" style="width: 5%;">No</th>
                    <th style="width: {{ $denganKelas ? 20 : 26 }}%;">Nama Murid</th>
                    @if ($denganKelas)<th style="width: 6%;">Kelas</th>@endif
                    <th class="angka" style="width: 11%; text-align: right;">Saldo</th>
                    <th class="angka" style="width: 14%; text-align: right;">Potongan</th>
                    <th class="angka" style="width: 11%; text-align: right;">Diterima</th>
                    <th style="width: 16%;">Nama Penerima</th>
                    <th style="width: 17%;">Tanda Tangan</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($baris as $nomor => $satu)
                    <tr>
                        <td class="no isi">{{ $nomor + 1 }}</td>
                        <td>{{ $satu['nama'] }}</td>
                        @if ($denganKelas)<td>{{ $satu['kelas'] }}</td>@endif
                        <td class="angka">{{ Rupiah::format($satu['saldo']) }}</td>
                        <td class="angka">
                            {{ Rupiah::format($satu['potongan']) }}
                            @if ($satu['tagihan'] !== '')
                                <div class="rincian">{{ $satu['tagihan'] }}</div>
                            @endif
                        </td>
                        <td class="angka"><strong>{{ Rupiah::format($satu['diterima']) }}</strong></td>
                        <td></td>
                        <td></td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="{{ $denganKelas ? 3 : 2 }}">Jumlah ({{ count($baris) }} anak)</td>
                    <td class="angka">{{ Rupiah::format($jumlah['saldo']) }}</td>
                    <td class="angka">{{ Rupiah::format($jumlah['potongan']) }}</td>
                    <td class="angka">{{ Rupiah::format($jumlah['diterima']) }}</td>
                    <td colspan="2"></td>
                </tr>
            </tfoot>
        </table>

        <table class="ttd">
            <tr>
                <td></td>
                <td class="blok">
                    <div>{{ $kota ? $kota.', ' : '' }}{{ now()->translatedFormat('j F Y') }}</div>
                    <div>Kepala RA</div>
                    <div class="ruang"></div>
                    @if ($kepala)
                        <div class="nama">{{ $kepala }}</div>
                    @else
                        <div class="titik">(....................................)</div>
                    @endif
                </td>
            </tr>
        </table>
    @endif
</body>
</html>
