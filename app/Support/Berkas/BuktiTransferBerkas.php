<?php

namespace App\Support\Berkas;

use App\Models\Keuangan\Pembayaran;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Akses bukti transfer (kunci bukti-transfer, id pembayaran): terbuka bagi pemegang izin pembayaran yang memeriksa bukti,
 * dan bagi wali yang tertaut ke salah satu murid pembayaran itu (alur 1, batas data wali).
 */
class BuktiTransferBerkas implements PemeriksaBerkas
{
    /**
     * Kunci jenis di alamat.
     */
    public function jenis(): string
    {
        return 'bukti-transfer';
    }

    /**
     * Mencari bukti pembayaran. Kosong jika pembayaran atau berkasnya tidak ada.
     */
    public function cari(string $id): ?BerkasDitemukan
    {
        $pembayaran = ctype_digit($id) ? Pembayaran::query()->find((int) $id) : null;

        if ($pembayaran === null || blank($pembayaran->bukti) || ! Storage::disk('local')->exists($pembayaran->bukti)) {
            return null;
        }

        $pdf = str_ends_with(strtolower($pembayaran->bukti), '.pdf');

        return new BerkasDitemukan('local', $pembayaran->bukti, 'bukti-'.$pembayaran->id.($pdf ? '.pdf' : '.jpg'), $pdf ? 'application/pdf' : 'image/jpeg');
    }

    /**
     * Pemegang izin lihat, verifikasi, atau batal pembayaran, atau wali dari murid yang dibayar.
     */
    public function bolehDibuka(Akun $akun, string $id): bool
    {
        if (! ctype_digit($id)) {
            return false;
        }

        if ($akun->can('pembayaran.lihat') || $akun->can('pembayaran.verifikasi') || $akun->can('pembayaran.batal')) {
            return true;
        }

        return DB::table('pembayaran_tagihan')
            ->join('tagihan', 'tagihan.id', '=', 'pembayaran_tagihan.tagihan_id')
            ->join('wali_murid', 'wali_murid.murid_id', '=', 'tagihan.murid_id')
            ->where('pembayaran_tagihan.pembayaran_id', (int) $id)
            ->where('wali_murid.akun_id', $akun->id)
            ->exists();
    }
}
