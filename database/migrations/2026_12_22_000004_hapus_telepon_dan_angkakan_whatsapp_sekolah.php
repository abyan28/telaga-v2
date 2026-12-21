<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Telepon sekolah dihapus dan WhatsApp sekolah disimpan sebagai angka saja (Task 14.4, keputusan pemilik projek
 * 2026-12-21). Tanda baca ditambahkan saat tampil.
 */
return new class extends Migration
{
    /**
     * Menghapus baris telepon dan membersihkan tanda baca dari nomor WhatsApp yang sudah tersimpan.
     */
    public function up(): void
    {
        DB::table('pengaturan')->where('kunci', 'kontak_telepon')->delete();

        $baris = DB::table('pengaturan')->where('kunci', 'kontak_whatsapp')->first();

        if ($baris === null) {
            return;
        }

        $nilai = json_decode((string) $baris->nilai, true);
        $angka = is_string($nilai) ? preg_replace('/\D/', '', $nilai) : '';

        DB::table('pengaturan')->where('kunci', 'kontak_whatsapp')->update(['nilai' => json_encode($angka)]);
    }

    /**
     * Tidak dapat dibalik: nomor telepon yang dihapus tidak tersimpan di tempat lain.
     */
    public function down(): void {}
};
