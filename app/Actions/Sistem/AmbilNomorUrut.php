<?php

namespace App\Actions\Sistem;

use App\Models\Sistem\NomorUrut;
use Illuminate\Support\Facades\DB;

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
            // Dua proses yang sama-sama membuat baris baru: salah satunya diabaikan, lalu keduanya mengunci baris yang sama.
            DB::table('nomor_urut')->insertOrIgnore([
                'kunci' => $kunci,
                'nomor_terakhir' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $baris = NomorUrut::query()->where('kunci', $kunci)->lockForUpdate()->firstOrFail();
            $baris->nomor_terakhir++;
            $baris->save();

            return $baris->nomor_terakhir;
        });
    }
}
