<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Memberi izin `ekspor.data_lengkap` kepada peran bawaan Guru yang sudah ada (keputusan pemilik projek, 2026-12-20,
     * Task 14.21). Isinya tetap terbatas pada murid kelas yang diampu. Pemasangan baru sudah mendapatnya dari
     * PeranBawaan::izinBawaan(). Aman diulang.
     */
    public function up(): void
    {
        $peran = DB::table('peran')->where('kode', 'guru')->pluck('id');

        foreach ($peran as $id) {
            DB::table('peran_izin')->insertOrIgnore(['peran_id' => $id, 'izin' => 'ekspor.data_lengkap']);
        }
    }

    /**
     * Mencabut izin itu dari peran Guru.
     */
    public function down(): void
    {
        $peran = DB::table('peran')->where('kode', 'guru')->pluck('id');
        DB::table('peran_izin')->whereIn('peran_id', $peran)->where('izin', 'ekspor.data_lengkap')->delete();
    }
};
