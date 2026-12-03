{{-- Tanda terima pembagian tabungan akhir tahun (alur 7, Pembagian akhir tahun; spec 3.7), siap dicetak dari peramban. --}}
@php
    $rupiah = fn (int $n): string => \App\Support\Rupiah::format($n);
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tanda Terima Pembagian Tabungan · {{ $judul }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: system-ui, -apple-system, "Segoe UI", sans-serif; color: #111; margin: 24px; font-size: 12px; }
        h1 { font-size: 16px; margin: 0 0 2px; }
        p.sub { margin: 0 0 16px; color: #444; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #999; padding: 6px 8px; vertical-align: top; }
        th { background: #f2f2f2; text-align: left; }
        td.angka { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
        td.ttd { width: 120px; height: 44px; }
        .alat { margin-bottom: 16px; }
        .alat button { font: inherit; padding: 6px 14px; cursor: pointer; }
        @media print { .alat { display: none; } body { margin: 0; } }
    </style>
</head>
<body>
    <div class="alat"><button type="button" onclick="window.print()">Cetak</button></div>
    <h1>Tanda Terima Pembagian Tabungan · {{ $pengaturan->namaSekolah() }}</h1>
    <p class="sub">{{ $judul }} · dicetak {{ now()->format('d/m/Y') }}</p>

    @if ($baris === [])
        <p>Tidak ada tabungan yang perlu dibagikan.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Murid</th>
                    <th>Kelas</th>
                    <th>Saldo</th>
                    <th>Potongan</th>
                    <th>Diterima</th>
                    <th>Nama Penerima</th>
                    <th>Tanda Tangan</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($baris as $nomor => $satu)
                    <tr>
                        <td>{{ $nomor + 1 }}</td>
                        <td>{{ $satu['nama'] }}</td>
                        <td>{{ $satu['kelas'] }}</td>
                        <td class="angka">{{ $rupiah($satu['saldo']) }}</td>
                        <td class="angka">
                            {{ $rupiah($satu['potongan']) }}
                            @if ($satu['tagihan'] !== '')
                                <div style="font-size: 10px; color: #555; white-space: normal; text-align: left;">{{ $satu['tagihan'] }}</div>
                            @endif
                        </td>
                        <td class="angka"><strong>{{ $rupiah($satu['diterima']) }}</strong></td>
                        <td></td>
                        <td class="ttd"></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</body>
</html>
