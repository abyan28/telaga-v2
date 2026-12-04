<?php

namespace App\Policies\Keuangan;

use App\Enums\Keuangan\StatusPembayaran;
use App\Models\Keuangan\Pembayaran;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\DB;

/**
 * Pembayaran (alur 1 dan 6): melihat dengan izin pembayaran mana pun, mencatat dengan `pembayaran.catat`, memverifikasi
 * dengan `pembayaran.verifikasi`, dan membatalkan dengan `pembayaran.batal`. Wali mengunggah bukti lewat portal.
 */
class PembayaranPolicy
{
    /**
     * Membuka halaman pembayaran.
     */
    public static function bolehMelihat(Akun $akun): bool
    {
        return $akun->can('pembayaran.lihat')
            || $akun->can('pembayaran.catat')
            || $akun->can('pembayaran.verifikasi')
            || $akun->can('pembayaran.batal')
            || $akun->can('pembayaran.pengembalian');
    }

    /**
     * Membuka daftar pembayaran.
     */
    public function viewAny(Akun $akun): bool
    {
        return self::bolehMelihat($akun);
    }

    /**
     * Melihat rincian satu pembayaran.
     */
    public function view(Akun $akun, Pembayaran $pembayaran): bool
    {
        return self::bolehMelihat($akun);
    }

    /**
     * Mencatat pembayaran langsung.
     */
    public function create(Akun $akun): bool
    {
        return $akun->can('pembayaran.catat');
    }

    /**
     * Mengesahkan atau menolak bukti yang Menunggu verifikasi.
     */
    public function verifikasi(Akun $akun, Pembayaran $pembayaran): bool
    {
        return $akun->can('pembayaran.verifikasi') && $pembayaran->status === StatusPembayaran::MenungguVerifikasi;
    }

    /**
     * Membatalkan pembayaran Sah.
     */
    public function batalkan(Akun $akun, Pembayaran $pembayaran): bool
    {
        return $akun->can('pembayaran.batal') && $pembayaran->status === StatusPembayaran::Sah;
    }

    /**
     * Membuka kuitansi PDF (alur 6, Kuitansi; spec 3.4). Hanya pembayaran bernomor kuitansi. Staf yang boleh melihat
     * pembayaran membuka kuitansi Sah dan Dibatalkan (bercap), wali dari murid yang dibayar hanya kuitansi Sah.
     */
    public function kuitansi(Akun $akun, Pembayaran $pembayaran): bool
    {
        if (blank($pembayaran->nomor_kuitansi)) {
            return false;
        }

        if (self::bolehMelihat($akun)) {
            return in_array($pembayaran->status, [StatusPembayaran::Sah, StatusPembayaran::Dibatalkan], true);
        }

        return $pembayaran->status === StatusPembayaran::Sah && self::milikKeluarga($akun, $pembayaran->id);
    }

    /**
     * Apakah pembayaran ini membayar tagihan anak yang tertaut ke akun itu, atau biaya pendaftaran PPDB yang
     * pendaftarannya dibuat akun itu (spec 4.3). Dipakai juga oleh akses bukti transfer.
     */
    public static function milikKeluarga(Akun $akun, int $idPembayaran): bool
    {
        return DB::table('pembayaran_tagihan')
            ->join('tagihan', 'tagihan.id', '=', 'pembayaran_tagihan.tagihan_id')
            ->leftJoin('wali_murid', fn ($j) => $j->on('wali_murid.murid_id', '=', 'tagihan.murid_id')->where('wali_murid.akun_id', $akun->id))
            ->leftJoin('pendaftaran', fn ($j) => $j->on('pendaftaran.id', '=', 'tagihan.pendaftaran_id')->whereNull('tagihan.murid_id')->where('pendaftaran.akun_id', $akun->id))
            ->where('pembayaran_tagihan.pembayaran_id', $idPembayaran)
            ->where(fn ($q) => $q->whereNotNull('wali_murid.akun_id')->orWhereNotNull('pendaftaran.id'))
            ->exists();
    }

    /**
     * Pembayaran tidak pernah diubah langsung (alur 6).
     */
    public function update(Akun $akun, Pembayaran $pembayaran): bool
    {
        return false;
    }

    /**
     * Pembayaran tidak pernah dihapus, hanya dibatalkan.
     */
    public function delete(Akun $akun, Pembayaran $pembayaran): bool
    {
        return false;
    }
}
