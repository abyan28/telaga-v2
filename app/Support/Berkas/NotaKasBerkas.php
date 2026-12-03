<?php

namespace App\Support\Berkas;

use App\Models\Keuangan\TransaksiKas;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\Storage;

/**
 * Akses foto nota kas (kunci nota-kas, id baris transaksi_kas): hanya untuk pemegang izin kas (spec 3.5).
 */
class NotaKasBerkas implements PemeriksaBerkas
{
    /**
     * Kunci jenis di alamat.
     */
    public function jenis(): string
    {
        return 'nota-kas';
    }

    /**
     * Mencari nota baris kas. Kosong jika baris atau berkasnya tidak ada.
     */
    public function cari(string $id): ?BerkasDitemukan
    {
        $baris = ctype_digit($id) ? TransaksiKas::query()->find((int) $id) : null;

        if ($baris === null || blank($baris->nota) || ! Storage::disk('local')->exists($baris->nota)) {
            return null;
        }

        $pdf = str_ends_with(strtolower($baris->nota), '.pdf');

        return new BerkasDitemukan('local', $baris->nota, 'nota-'.$baris->id.($pdf ? '.pdf' : '.jpg'), $pdf ? 'application/pdf' : 'image/jpeg');
    }

    /**
     * Pemegang salah satu izin kas.
     */
    public function bolehDibuka(Akun $akun, string $id): bool
    {
        return ctype_digit($id) && ($akun->can('kas.lihat') || $akun->can('kas.catat') || $akun->can('kas.batal') || $akun->can('kas.atur'));
    }
}
