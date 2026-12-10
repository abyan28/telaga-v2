<?php

namespace App\Support\Ppdb;

use App\Models\Keuangan\Tagihan;
use App\Models\Ppdb\PengecualianTunggakanPpdb;
use App\Models\Ppdb\PeriodePpdb;
use App\Models\Sistem\Akun;
use App\Models\Sistem\Pegawai;
use App\Support\Rupiah;
use Illuminate\Support\Facades\DB;

/**
 * Pemblokiran kiriman pertama formulir PPDB bagi wali yang menunggak (alur 5 Pendaftaran, spec 11.14 bagian C).
 * Tunggakan dihitung dari semua anak yang tertaut ke akun pendaftar, apa pun status muridnya. Karena tagihan melekat pada
 * murid, tagihan yang dibayar atau dicatat lewat wali lain dari anak yang sama ikut terhitung. Akun yang terhubung ke data
 * pegawai dan akun yang diberi pengecualian untuk periode itu tidak diblokir.
 */
final class TunggakanPendaftar
{
    /**
     * Jumlah sisa tunggakan (lewat jatuh tempo dan belum lunas) semua anak yang tertaut ke akun itu.
     */
    public static function jumlah(Akun $akun): int
    {
        return (int) Tagihan::query()
            ->tunggakan()
            ->whereIn('murid_id', DB::table('wali_murid')->where('akun_id', $akun->id)->select('murid_id'))
            ->sum(DB::raw('nominal - terbayar'));
    }

    /**
     * Apakah akun itu dibebaskan dari pemblokiran pada periode itu: terhubung ke data pegawai, atau punya pengecualian.
     */
    public static function dibebaskan(Akun $akun, PeriodePpdb $periode): bool
    {
        return Pegawai::query()->where('akun_id', $akun->id)->exists()
            || PengecualianTunggakanPpdb::query()->where('akun_id', $akun->id)->where('periode_ppdb_id', $periode->id)->exists();
    }

    /**
     * Pesan pemblokiran untuk akun itu pada periode itu, atau null jika formulir boleh dikirim. Tanpa nama anak.
     */
    public static function pesan(Akun $akun, PeriodePpdb $periode): ?string
    {
        $jumlah = self::jumlah($akun);

        if ($jumlah <= 0 || self::dibebaskan($akun, $periode)) {
            return null;
        }

        return 'Formulir belum dapat dikirim karena masih ada tunggakan sebesar '.Rupiah::format($jumlah).'. Silakan hubungi Bendahara sekolah.';
    }
}
