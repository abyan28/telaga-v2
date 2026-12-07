<?php

namespace App\Http\Controllers\Keuangan;

use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use App\Http\Controllers\Controller;
use App\Models\Keuangan\AkunKas;
use App\Support\Ekspor\BukuLaporan;
use App\Support\Ekspor\LembarExcel;
use App\Support\Keuangan\BentukLaporan;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Unduhan laporan keuangan dalam Excel atau PDF (spec 5.3): kas bulanan, tabungan per periode, dan rekap tunggakan.
 * Angkanya diambil dari pembaca yang sama dengan halaman (`BentukLaporan`). Izin `laporan_keuangan.lihat` diperiksa di
 * rute, dan setiap unduhan dicatat di log. Pilihan yang tidak sah kembali ke bawaan, seperti di halaman.
 */
class UnduhLaporanKeuangan extends Controller
{
    /** Jenis laporan yang dapat diunduh. */
    public const JENIS = ['kas', 'tabungan', 'tunggakan'];

    /** Format berkas yang dapat diunduh. */
    public const FORMAT = ['xlsx', 'pdf'];

    /**
     * Mengirim berkas untuk jenis dan format yang diminta. Jenis atau format di luar daftar menghasilkan 404.
     */
    public function __invoke(Request $request, string $jenis, string $format): Response
    {
        abort_unless(in_array($jenis, self::JENIS, true) && in_array($format, self::FORMAT, true), 404);

        $laporan = $this->susun($request, $jenis);
        $nama = $laporan['nama'].'-'.now()->format('Y-m-d').'.'.$format;

        app(CatatLog::class)->handle(AksiLog::Ekspor, "mengunduh {$laporan['judul']} ({$format})", null, null, null, ['jenis' => $jenis, 'format' => $format]);

        if ($format === 'xlsx') {
            $isi = LembarExcel::isi((new BukuLaporan)->susun($laporan, now()));

            return response($isi, 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="'.$nama.'"',
            ]);
        }

        // Cache huruf dompdf ditulis ke storage/fonts, yang belum tentu ada di pemasangan baru.
        File::ensureDirectoryExists(storage_path('fonts'));

        return Pdf::loadView('cetak.laporan-keuangan', ['laporan' => $laporan])
            ->setPaper('a4', 'portrait')
            ->setOption('isFontSubsettingEnabled', true)
            ->stream($nama);
    }

    /**
     * Menyusun laporan dari pilihan di alamat: `bulan` dan `akun` (kas), `dari` dan `sampai` (tabungan), `kelas` (tunggakan).
     *
     * @return array<string, mixed>
     */
    private function susun(Request $request, string $jenis): array
    {
        $bentuk = new BentukLaporan;

        if ($jenis === 'kas') {
            $bulan = (string) $request->query('bulan', '');
            $tanggal = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulan) === 1 ? Carbon::createFromFormat('Y-m-d', $bulan.'-01')->startOfDay() : today();
            $akun = $request->filled('akun') ? AkunKas::query()->find($request->query('akun')) : null;

            return $bentuk->kas($tanggal, $akun);
        }

        if ($jenis === 'tabungan') {
            $dari = $this->tanggal($request->query('dari')) ?? today()->startOfMonth();
            $sampai = $this->tanggal($request->query('sampai')) ?? today();

            if ($dari->gt($sampai)) {
                [$dari, $sampai] = [today()->startOfMonth(), today()];
            }

            return $bentuk->tabungan($dari, $sampai);
        }

        return $bentuk->tunggakan($request->filled('kelas') ? (int) $request->query('kelas') : null);
    }

    /**
     * Tanggal dari isian alamat, atau kosong jika tidak dapat dibaca.
     */
    private function tanggal(mixed $nilai): ?Carbon
    {
        if (! is_string($nilai) || $nilai === '') {
            return null;
        }

        try {
            return Carbon::parse($nilai)->startOfDay();
        } catch (Throwable) {
            return null;
        }
    }
}
