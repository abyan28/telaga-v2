<?php

namespace App\Http\Controllers\Keuangan;

use App\Enums\Sistem\KunciPengaturan;
use App\Filament\Pages\Keuangan\PembagianAkhirTahun;
use App\Filament\Resources\Keuangan\SaldoTabungan\SaldoTabunganResource;
use App\Http\Controllers\Controller;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Keuangan\Tagihan;
use App\Models\Sistem\Akun;
use App\Support\Keuangan\PembagianTabungan;
use App\Support\Pengaturan;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tanda terima pembagian tabungan akhir tahun per kelas (alur 7, Pembagian akhir tahun): PDF A4 tegak berkop berisi
 * saldo, potongan beserta tagihannya, uang yang diterima, kolom nama penerima dan tanda tangan, baris Jumlah, dan tanda
 * tangan Kepala RA. Potongan yang diubah di halaman ikut lewat parameter, tetapi tetap dibatasi tagihan milik anak itu.
 */
class CetakPembagianTabungan extends Controller
{
    /**
     * Menampilkan PDF untuk saringan kelas `kelas` dan potongan `potongan[id murid]` (id tagihan dipisah koma).
     */
    public function __invoke(Request $request): Response
    {
        $kelas = $request->query('kelas');
        $data = self::data(is_string($kelas) ? $kelas : null, (array) $request->query('potongan', []));

        return self::buat($data)->stream('tanda-terima-pembagian-tabungan-'.Str::slug($data['judul']).'.pdf');
    }

    /**
     * Menyusun PDF dari tampilan `cetak.pembagian-tabungan`, lalu menulis nomor halaman "Halaman x dari y" di pojok
     * kanan bawah setiap halaman (dompdf tidak mengenal counter(pages) di CSS).
     *
     * @param  array<string, mixed>  $data
     */
    public static function buat(array $data): \Barryvdh\DomPDF\PDF
    {
        // Cache huruf dompdf ditulis ke storage/fonts, yang belum tentu ada di pemasangan baru.
        File::ensureDirectoryExists(storage_path('fonts'));

        $pdf = Pdf::loadView('cetak.pembagian-tabungan', $data)
            ->setPaper('a4', 'portrait')
            ->setOption('isFontSubsettingEnabled', true);
        $pdf->render();

        $dompdf = $pdf->getDomPDF();
        $huruf = $dompdf->getFontMetrics()->getFont('Arimo') ?? $dompdf->getFontMetrics()->getFont('helvetica');
        $kanvas = $dompdf->getCanvas();
        $teks = 'Halaman {PAGE_NUM} dari {PAGE_COUNT}';
        $lebar = $dompdf->getFontMetrics()->getTextWidth('Halaman 99 dari 99', $huruf, 7.5);
        // A4 595 × 842 pt; margin kanan 14 mm ≈ 40 pt, garis kaki 10 mm di bawah batas isi.
        $kanvas->page_text($kanvas->get_width() - 40 - $lebar, $kanvas->get_height() - 45.4 + 28.3 - 9.5, $teks, $huruf, 7.5, [0.4, 0.4, 0.4]);

        return $pdf;
    }

    /**
     * Data tampilan tanda terima: baris per anak, judul saringan, tahun ajaran, wali kelas, jumlah, dan penanda tangan.
     *
     * @param  array<mixed>  $ubahan  potongan yang diubah di halaman, per id murid
     * @return array<string, mixed>
     */
    public static function data(?string $kelas, array $ubahan): array
    {
        $murid = PembagianAkhirTahun::saringKelas(
            Murid::query()
                ->whereRaw(SaldoTabunganResource::RUMUS_SALDO.' > 0')
                ->select('murid.*')
                ->selectRaw(SaldoTabunganResource::RUMUS_SALDO.' AS saldo_tabungan')
                ->with('penempatanHariIni.kelas'),
            $kelas,
        )->orderBy('nama_lengkap')->get();

        $baris = $murid->map(function (Murid $satu) use ($ubahan): array {
            $saldo = (int) $satu->getAttribute('saldo_tabungan');
            $pilihan = isset($ubahan[$satu->id]) && is_string($ubahan[$satu->id])
                ? array_values(array_filter(array_map('intval', explode(',', $ubahan[$satu->id]))))
                : PembagianTabungan::usulanTagihan($satu);
            $potongan = PembagianTabungan::potongan($satu, $pilihan, $saldo);

            return [
                'nama' => $satu->nama_lengkap,
                'kelas' => $satu->penempatanHariIni->kelas->nama ?? $satu->status->label(),
                'saldo' => $saldo,
                'potongan' => array_sum($potongan),
                'tagihan' => Tagihan::query()->whereKey(array_keys($potongan))->orderBy('jatuh_tempo')->pluck('nama')->implode(', '),
                'diterima' => $saldo - array_sum($potongan),
            ];
        })->all();

        $kelasTerpilih = is_numeric($kelas) ? Kelas::query()->find($kelas) : null;
        $penandaTangan = app(Pengaturan::class)->ambil(KunciPengaturan::AkunPenandaTanganId);

        return [
            'baris' => $baris,
            'judul' => match (true) {
                $kelas === PembagianAkhirTahun::TIDAK_AKTIF => 'Murid yang sudah tidak aktif',
                $kelasTerpilih !== null => "Kelas {$kelasTerpilih->nama}",
                default => 'Semua kelas',
            },
            // Satu lembar satu kelas tidak memerlukan kolom Kelas.
            'denganKelas' => $kelasTerpilih === null,
            'tahunAjaran' => TahunAjaran::aktif()?->nama,
            'waliKelas' => $kelasTerpilih?->waliKelasPada()?->nama,
            'jumlah' => [
                'saldo' => array_sum(array_column($baris, 'saldo')),
                'potongan' => array_sum(array_column($baris, 'potongan')),
                'diterima' => array_sum(array_column($baris, 'diterima')),
            ],
            'kepala' => blank($penandaTangan) ? null : Akun::query()->find((int) $penandaTangan)?->nama,
        ];
    }
}
