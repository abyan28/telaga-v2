{{-- Kuitansi pembayaran (alur 6, Kuitansi; arsi 6, PDF lain; spec 3.4): A5 mendatar untuk dompdf, huruf Arimo. --}}
@php
    use App\Enums\Keuangan\CaraPembayaran;
    use App\Enums\Keuangan\MetodePembayaran;
    use App\Enums\Keuangan\StatusPembayaran;
    use App\Enums\Sistem\KunciPengaturan;
    use App\Support\Rupiah;
    use App\Support\Terbilang;
    use Illuminate\Support\Facades\Storage;

    $huruf = fn (string $berkas): string => str_replace('\\', '/', resource_path('fonts/arimo/'.$berkas));

    $lokasiLogo = $pengaturan->ambil(KunciPengaturan::Logo);
    $berkasLogo = is_string($lokasiLogo) && $lokasiLogo !== '' && Storage::disk('public')->exists($lokasiLogo)
        ? Storage::disk('public')->path($lokasiLogo)
        : public_path('images/logo-ra.png');
    $logo = is_file($berkasLogo) ? 'data:'.(mime_content_type($berkasLogo) ?: 'image/png').';base64,'.base64_encode((string) file_get_contents($berkasLogo)) : null;

    $alamat = $pengaturan->ambil(KunciPengaturan::Alamat);
    $kontak = collect([
        ($t = $pengaturan->ambil(KunciPengaturan::KontakTelepon)) ? 'Telp. '.$t : null,
        ($w = $pengaturan->ambil(KunciPengaturan::KontakWhatsapp)) ? 'WA '.$w : null,
        $pengaturan->ambil(KunciPengaturan::KontakEmail) ?: null,
    ])->filter()->implode(' · ');

    // Nama anak per tagihan: murid beserta NIS-nya, atau anak pendaftar PPDB yang belum menjadi murid (spec 4.3).
    $anak = $pembayaran->tagihan
        ->map(fn ($t) => $t->murid !== null ? $t->murid->nama_lengkap.($t->murid->nis ? ' (NIS '.$t->murid->nis.')' : '') : $t->namaAnak())
        ->unique()->sort()->values();
    $banyakMurid = $anak->count() > 1;
    $tagihan = $pembayaran->tagihan->sortBy([['jatuh_tempo', 'asc'], ['id', 'asc']])->values();

    $cara = match (true) {
        $pembayaran->cara === CaraPembayaran::DariTabungan => 'Dibayar dari tabungan murid',
        $pembayaran->metode === MetodePembayaran::Transfer => 'Transfer'
            .($pembayaran->bank_asal ? ' dari '.$pembayaran->bank_asal : '')
            .($pembayaran->akunKas ? ' ke '.$pembayaran->akunKas->labelPilihan() : ''),
        default => 'Tunai',
    };

    $tanggalSah = $pembayaran->sah_pada ?? $pembayaran->tanggal_bayar;
    $pengesah = $pembayaran->diverifikasiOleh ?? $pembayaran->dicatatOleh;
    $dibatalkan = $pembayaran->status === StatusPembayaran::Dibatalkan;
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Kuitansi {{ $pembayaran->nomor_kuitansi }}</title>
    <style>
        @font-face { font-family: 'Arimo'; font-style: normal; font-weight: normal; src: url('{{ $huruf('Arimo-Regular.ttf') }}') format('truetype'); }
        @font-face { font-family: 'Arimo'; font-style: normal; font-weight: bold; src: url('{{ $huruf('Arimo-Bold.ttf') }}') format('truetype'); }
        @page { margin: 7mm 12mm; }
        * { box-sizing: border-box; }
        body { font-family: 'Arimo', sans-serif; font-size: 9pt; color: #1a1a1a; margin: 0; }
        table { width: 100%; border-collapse: collapse; }
        .kop td { vertical-align: middle; }
        .kop .logo { width: 16mm; }
        .kop .logo img { width: 14mm; height: 14mm; }
        .kop .sekolah { font-size: 13pt; font-weight: bold; }
        .kop .alamat { font-size: 8pt; color: #444; }
        .kop .judul { text-align: right; }
        .kop .judul .kata { font-size: 15pt; font-weight: bold; letter-spacing: 2pt; color: #1f5c46; }
        .kop .judul .nomor { font-size: 9pt; }
        .garis { border-bottom: 1.5pt solid #1f5c46; margin: 2mm 0 3mm; }
        .identitas td { padding: 0.3mm 0; vertical-align: top; }
        .identitas .label { width: 32mm; color: #444; }
        .identitas .titik { width: 3mm; }
        .rincian { margin-top: 2.5mm; }
        .rincian th { text-align: left; font-size: 8.5pt; background: #eef3f0; border-bottom: 0.75pt solid #9bb5a9; padding: 1.2mm 2mm; }
        .rincian td { padding: 0.5mm 2mm; border-bottom: 0.5pt solid #ddd; }
        .rincian .angka { text-align: right; white-space: nowrap; }
        .rincian .total td { font-weight: bold; border-bottom: none; border-top: 0.75pt solid #9bb5a9; }
        .terbilang { margin-top: 2mm; padding: 1.5mm 2.5mm; background: #f6f6f1; border-left: 2pt solid #1f5c46; }
        .kaki { margin-top: 2mm; page-break-inside: avoid; }
        .kaki td { vertical-align: top; }
        .pengesahan { width: 62mm; border: 0.75pt solid #1a1a1a; padding: 1.8mm 3mm; }
        .pengesahan .judul-kotak { font-size: 7.5pt; font-weight: bold; letter-spacing: 1pt; color: #444; }
        .pengesahan .nama { font-size: 10pt; font-weight: bold; margin-top: 0.8mm; }
        .pengesahan .keterangan { font-size: 8pt; color: #333; }
        .catatan { font-size: 7.5pt; color: #555; }
        .cap { position: absolute; top: 46mm; left: 45mm; width: 100mm; text-align: center; border: 2.5pt solid #b3261e; color: #b3261e; font-size: 26pt; font-weight: bold; letter-spacing: 4pt; padding: 2mm 0 1mm; transform: rotate(-12deg); opacity: 0.55; }
        .cap .kecil { display: block; font-size: 9pt; letter-spacing: 0; font-weight: normal; }
    </style>
</head>
<body>
    @if ($dibatalkan)
        <div class="cap">DIBATALKAN<span class="kecil">{{ $pembayaran->dibatalkan_pada?->format('d/m/Y') }} · {{ $pembayaran->alasan_batal }}</span></div>
    @endif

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
            <td class="judul">
                <div class="kata">KUITANSI</div>
                <div class="nomor">No. {{ $pembayaran->nomor_kuitansi }}</div>
            </td>
        </tr>
    </table>
    <div class="garis"></div>

    <table class="identitas">
        <tr><td class="label">Telah diterima dari</td><td class="titik">:</td><td>Orang tua/wali {{ $pembayaran->namaMurid() }}</td></tr>
        <tr><td class="label">Nama murid</td><td class="titik">:</td><td><strong>{{ $anak->implode(', ') }}</strong></td></tr>
        <tr><td class="label">Tanggal bayar</td><td class="titik">:</td><td>{{ $pembayaran->tanggal_bayar->format('d/m/Y') }}</td></tr>
        <tr><td class="label">Cara bayar</td><td class="titik">:</td><td>{{ $cara }}</td></tr>
    </table>

    <table class="rincian">
        <thead>
            <tr>
                <th style="width: 8mm;">No</th>
                <th>Untuk pembayaran</th>
                @if ($banyakMurid)<th>Murid</th>@endif
                <th class="angka" style="text-align: right;">Jumlah</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($tagihan as $nomor => $satu)
                <tr>
                    <td>{{ $nomor + 1 }}</td>
                    <td>{{ $satu->nama }}</td>
                    @if ($banyakMurid)<td>{{ $satu->namaAnak() }}</td>@endif
                    <td class="angka">{{ Rupiah::format((int) $satu->pivot->jumlah) }}</td>
                </tr>
            @endforeach
            <tr class="total">
                <td colspan="{{ $banyakMurid ? 3 : 2 }}">Jumlah</td>
                <td class="angka">{{ Rupiah::format($pembayaran->jumlah) }}</td>
            </tr>
        </tbody>
    </table>
    <div class="terbilang">Terbilang: {{ Terbilang::rupiah($pembayaran->jumlah) }}</div>

    <table class="kaki">
        <tr>
            <td class="catatan">
                @if ($pembayaran->keterangan)Keterangan: {{ $pembayaran->keterangan }}<br>@endif
                Dicetak dari {{ $pengaturan->namaAplikasi() }} pada {{ now()->format('d/m/Y H:i') }}.
            </td>
            {{-- Kuitansi elektronik: tanpa tanda tangan dan stempel; pengesahan berupa nama Bendahara beserta waktu sah (Task 14.10, catatan 186). --}}
            <td style="width: 62mm;">
                <div class="pengesahan">
                    <div class="judul-kotak">PENGESAHAN</div>
                    <div class="nama">{{ $pengesah->nama ?? '-' }}</div>
                    <div class="keterangan">Bendahara {{ $pengaturan->namaSekolah() }}</div>
                    <div class="keterangan">Disahkan {{ $tanggalSah->format('d/m/Y') }}@if ($pembayaran->sah_pada) pukul {{ $pembayaran->sah_pada->format('H.i') }}@endif</div>
                </div>
            </td>
        </tr>
    </table>
</body>
</html>
