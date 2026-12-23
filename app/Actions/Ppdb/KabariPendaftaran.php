<?php

namespace App\Actions\Ppdb;

use App\Enums\Sistem\Izin;
use App\Models\Kesiswaan\Murid;
use App\Models\Keuangan\Tagihan;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Sistem\Akun;
use App\Notifications\Ppdb\DataTambahanDiminta;
use App\Notifications\Ppdb\IsianPendaftaranDibetulkan;
use App\Notifications\Ppdb\StatusPendaftaranBerubah;
use App\Notifications\Sistem\NotifikasiSistem;
use App\Support\PenerimaNotifikasi;
use App\Support\Rupiah;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;

/**
 * Kabar PPDB (alur 5 Email ke wali, alur 12): status pendaftaran ke akun pendaftar, dan kejadian pemeriksaan ke pemegang
 * izin `ppdb.terima` (bukan yang hanya Admin). Dipanggil di dalam transaksi pemanggil, sehingga email diantrekan setelah
 * transaksi selesai dan kegagalannya tidak membatalkan perubahan status.
 */
class KabariPendaftaran
{
    public function __construct(private PenerimaNotifikasi $penerima) {}

    /**
     * Mengabari akun pendaftar yang Aktif atau Belum aktif tentang perubahan status pendaftarannya.
     *
     * @param  list<string>  $rincian
     */
    public function wali(Pendaftaran $pendaftaran, string $kejadian, ?string $catatan = null, array $rincian = []): void
    {
        $pendaftaran->loadMissing(['akun', 'periode.tahunAjaran']);
        $akun = $pendaftaran->akun;

        if (! in_array($akun->status, [Akun::STATUS_AKTIF, Akun::STATUS_BELUM_AKTIF], true)) {
            return;
        }

        Notification::send($akun, new StatusPendaftaranBerubah(
            $pendaftaran->slug,
            $kejadian,
            $pendaftaran->nama_lengkap,
            $pendaftaran->periode->nama(),
            $catatan,
            $rincian,
        ));
    }

    /**
     * Mengabari akun pendaftar bahwa Operator membetulkan isian formulir anaknya (alur 5). Hanya nama isian dan alasan
     * yang disampaikan, tanpa nilainya.
     *
     * @param  list<string>  $isian  nama isian yang berubah
     */
    public function isianDibetulkan(Pendaftaran $pendaftaran, string $alasan, array $isian): void
    {
        $pendaftaran->loadMissing('akun');
        $akun = $pendaftaran->akun;

        if (! in_array($akun->status, [Akun::STATUS_AKTIF, Akun::STATUS_BELUM_AKTIF], true)) {
            return;
        }

        Notification::send($akun, new IsianPendaftaranDibetulkan($pendaftaran->slug, $pendaftaran->nama_lengkap, $alasan, $isian));
    }

    /**
     * Mengajak akun pendaftar melengkapi data tambahan EMIS anaknya (spec 4A.3), setelah pendaftaran Diterima.
     */
    public function dataTambahan(Pendaftaran $pendaftaran, Murid $murid): void
    {
        $pendaftaran->loadMissing('akun');
        $akun = $pendaftaran->akun;

        if (! in_array($akun->status, [Akun::STATUS_AKTIF, Akun::STATUS_BELUM_AKTIF], true)) {
            return;
        }

        Notification::send($akun, new DataTambahanDiminta($murid->slug, $murid->nama_lengkap));
    }

    /**
     * Mengabari pemegang izin pemeriksaan PPDB, tanpa email.
     */
    public function staf(NotifikasiSistem $notifikasi): void
    {
        $penerima = $this->penerima->pemegangIzin(Izin::PpdbTerima);

        if ($penerima->isNotEmpty()) {
            Notification::send($penerima, $notifikasi);
        }
    }

    /**
     * Kalimat rincian tagihan untuk email, misalnya "Uang Pangkal Rp1.300.000" lalu total dan jatuh temponya.
     *
     * @param  iterable<Tagihan>  $tagihan
     * @return list<string>
     */
    public static function rincianTagihan(iterable $tagihan): array
    {
        $daftar = collect($tagihan)->values();

        if ($daftar->isEmpty()) {
            return [];
        }

        $baris = $daftar->map(fn (Tagihan $t): string => $t->nama.' '.Rupiah::format($t->nominal))->implode(', ');
        $jatuhTempo = $daftar->min(fn (Tagihan $t): string => $t->jatuh_tempo->toDateString());

        return [
            "Tagihan: {$baris}.",
            'Total '.Rupiah::format((int) $daftar->sum('nominal')).', jatuh tempo '.Carbon::parse($jatuhTempo)->format('d/m/Y').'.',
        ];
    }
}
