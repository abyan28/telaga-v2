<?php

namespace App\Http\Controllers\Absensi;

use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use App\Http\Controllers\Controller;
use App\Models\Kesiswaan\Semester;
use App\Models\Sistem\Akun;
use App\Support\Absensi\BentukRekapAbsensi;
use App\Support\Absensi\RekapAbsensi;
use App\Support\Ekspor\BukuLaporan;
use App\Support\Ekspor\LembarExcel;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpFoundation\Response;

/**
 * Unduhan rekap absensi satu kelas dalam Excel atau PDF (alur 8, Rekap absensi; spec 6.2). Kelas dibatasi seperti di
 * halaman Rekap Absensi: kelas di luar jangkauan akun menghasilkan 404. Periode: `YYYY-MM` atau `semester-{id}`.
 * Setiap unduhan dicatat di log.
 */
class UnduhRekapAbsensi extends Controller
{
    /** Format berkas yang dapat diunduh. */
    public const FORMAT = ['xlsx', 'pdf'];

    /**
     * Mengirim berkas rekap. Format, kelas, atau periode yang tidak sah menghasilkan 404.
     */
    public function __invoke(Request $request, string $format): Response
    {
        abort_unless(in_array($format, self::FORMAT, true), 404);

        $akun = $request->user();
        $kelas = $akun instanceof Akun ? RekapAbsensi::kelasUntuk($akun)?->with('tahunAjaran')->find((int) $request->query('kelas')) : null;
        abort_if($kelas === null, 404);

        $periode = (string) $request->query('periode', '');

        if (preg_match('/^semester-(\d+)$/', $periode, $cocok) === 1) {
            $tujuan = Semester::query()->find((int) $cocok[1]);
        } elseif (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $periode) === 1) {
            $tujuan = Carbon::createFromFormat('Y-m-d', $periode.'-01')->startOfDay();
        } else {
            $tujuan = null;
        }

        abort_if($tujuan === null, 404);

        $laporan = app(BentukRekapAbsensi::class)->susun($kelas, $tujuan);
        $nama = $laporan['nama'].'.'.$format;

        app(CatatLog::class)->handle(AksiLog::Ekspor, "mengunduh {$laporan['judul']} ({$format})", null, null, null, ['jenis' => 'rekap_absensi', 'format' => $format, 'kelas' => $kelas->nama, 'periode' => $periode]);

        if ($format === 'xlsx') {
            return response(LembarExcel::isi((new BukuLaporan)->susun($laporan, now())), 200, [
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
}
