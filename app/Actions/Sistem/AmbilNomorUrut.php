<?php

namespace App\Actions\Sistem;

use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Mengambil nomor berikutnya dari penghitung yang berurutan dan tidak boleh ganda
 * (NIS, nomor pendaftaran, nomor kuitansi, nomor surat). docs/database.md, bagian Nomor urut.
 */
class AmbilNomorUrut
{
    /**
     * Menaikkan penghitung `$kunci` satu angka dan mengembalikan nomornya. Baris penghitung dibuat
     * otomatis saat masa berlaku baru dimulai. Barisnya dikunci sampai transaksi selesai, sehingga dua
     * proses yang meminta bersamaan tidak mendapat nomor yang sama. Jika dipanggil di dalam transaksi
     * pemanggil, kunci bertahan sampai transaksi pemanggil selesai, dan nomor ikut batal bila transaksi
     * itu dibatalkan, sehingga tidak ada celah.
     */
    public function handle(string $kunci): int
    {
        return DB::transaction(function () use ($kunci): int {
            // Baris yang sudah ada dinaikkan dengan satu UPDATE yang langsung mengunci eksklusif. Menyisipkan
            // lebih dulu memegang kunci bersama pada baris itu, sehingga dua proses yang bersamaan saling
            // menunggu dan salah satunya gagal dengan deadlock.
            $nomor = $this->naikkan($kunci);

            if ($nomor !== null) {
                return $nomor;
            }

            // Masa berlaku baru: dua proses yang sama-sama membuat baris, salah satunya diabaikan.
            DB::table('nomor_urut')->insertOrIgnore([
                'kunci' => $kunci,
                'nomor_terakhir' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return $this->naikkan($kunci) ?? throw new RuntimeException("Penghitung {$kunci} tidak dapat dibuat.");
        });
    }

    /**
     * Menaikkan penghitung satu angka dan membaca nilainya pada koneksi yang sama. Null jika barisnya belum ada.
     */
    private function naikkan(string $kunci): ?int
    {
        $berubah = DB::table('nomor_urut')->where('kunci', $kunci)->update([
            'nomor_terakhir' => DB::raw('LAST_INSERT_ID(nomor_terakhir + 1)'),
            'updated_at' => now(),
        ]);

        return $berubah === 0 ? null : (int) DB::selectOne('select LAST_INSERT_ID() as nomor')->nomor;
    }
}
