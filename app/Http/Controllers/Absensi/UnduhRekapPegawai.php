<?php

namespace App\Http\Controllers\Absensi;

use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use App\Http\Controllers\Controller;
use App\Support\Absensi\BentukRekapPegawai;
use App\Support\Ekspor\BukuLaporan;
use App\Support\Ekspor\LembarExcel;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/**
 * Unduhan rekap absensi pegawai satu bulan dalam Excel atau PDF (alur 10, Rekap). Izin `absensi_pegawai.lihat`,
 * dan setiap unduhan dicatat di log.
 */
class UnduhRekapPegawai extends Controller
{
    /**
     * Mengirim berkas rekap. Format atau bulan yang tidak sah menghasilkan 404.
     */
    public function __invoke(Request $request, string $format): Response
    {
        Gate::authorize('absensi_pegawai.lihat');

        $bulan = (string) $request->query('bulan', '');
        abort_unless(in_array($format, UnduhRekapAbsensi::FORMAT, true) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulan) === 1, 404);

        $laporan = app(BentukRekapPegawai::class)->susun(Carbon::parse($bulan.'-01'));
        $nama = $laporan['nama'].'.'.$format;

        app(CatatLog::class)->handle(AksiLog::Ekspor, "mengunduh {$laporan['judul']} {$laporan['bagian'][0]['judul']} ({$format})", null, null, null, ['jenis' => 'rekap_absensi_pegawai', 'format' => $format, 'bulan' => $bulan]);

        if ($format === 'xlsx') {
            return response(LembarExcel::isi((new BukuLaporan)->susun($laporan, now())), 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="'.$nama.'"',
            ]);
        }

        // Cache huruf dompdf ditulis ke storage/fonts, yang belum tentu ada di pemasangan baru.
        File::ensureDirectoryExists(storage_path('fonts'));

        return Pdf::loadView('cetak.laporan-keuangan', ['laporan' => $laporan])
            ->setPaper('a4', 'landscape')
            ->setOption('isFontSubsettingEnabled', true)
            ->stream($nama);
    }
}
