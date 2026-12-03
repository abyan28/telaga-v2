<?php

namespace App\Actions\Kesiswaan;

use App\Enums\Sistem\Izin;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Sistem\Akun;
use App\Notifications\Kesiswaan\AktivasiTahunAjaranBelum;
use App\Support\PenerimaNotifikasi;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Notification;

/**
 * Pengingat aktivasi tahun ajaran (alur 4 dan 12, spec 2.6 Keputusan 4). Aktivasi tetap manual: perintah harian ini
 * hanya mengirim notifikasi ke pemegang izin akademik.kelola selain Admin, atau ke Admin jika tidak ada.
 */
class IngatkanAktivasiTahunAjaran
{
    /** Jarak hari pengingat pertama sebelum tanggal mulai tahun ajaran berikutnya. */
    public const HARI_SEBELUM = 14;

    public function __construct(private PenerimaNotifikasi $penerima) {}

    /**
     * Mengirim pengingat jika hari ini tepat 14 hari sebelum tanggal mulai tahun berikutnya, atau tanggal mulainya
     * sudah lewat. Akun yang hari itu sudah diingatkan dilewati. Mengembalikan jumlah akun yang dikirimi.
     */
    public function handle(?CarbonInterface $hari = null): int
    {
        $hari = ($hari ?? now())->copy()->startOfDay();
        $tahun = TahunAjaran::berikutnya();

        if ($tahun === null) {
            return 0;
        }

        $mulai = $tahun->tanggal_mulai->copy()->startOfDay();
        $sudahLewat = $hari->greaterThanOrEqualTo($mulai);

        if (! $sudahLewat && ! $hari->equalTo($mulai->copy()->subDays(self::HARI_SEBELUM))) {
            return 0;
        }

        $penerima = $this->penerima->pemegangIzin(Izin::AkademikKelola);
        $penerima = $penerima->isEmpty() ? $this->penerima->admin() : $penerima;

        $belum = $penerima->reject(fn (Akun $akun): bool => $akun->notifications()
            ->where('type', AktivasiTahunAjaranBelum::class)
            ->where('created_at', '>=', $hari)
            ->exists());

        if ($belum->isEmpty()) {
            return 0;
        }

        Notification::send($belum, new AktivasiTahunAjaranBelum($tahun->id, $tahun->nama, $tahun->tanggal_mulai->format('d/m/Y'), $sudahLewat));

        return $belum->count();
    }
}
