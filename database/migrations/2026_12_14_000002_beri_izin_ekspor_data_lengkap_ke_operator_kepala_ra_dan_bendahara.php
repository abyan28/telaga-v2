<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Memberi izin `ekspor.data_lengkap` kepada peran bawaan Operator, Kepala RA, dan Bendahara yang sudah ada
     * (keputusan pemilik projek, 2026-12-10). Pemasangan baru sudah mendapatnya dari PeranBawaan::izinBawaan(). Aman diulang.
     */
    public function up(): void
    {
        $peran = DB::table('peran')->whereIn('kode', ['operator', 'kepala_ra', 'bendahara'])->pluck('id');

        foreach ($peran as $id) {
            DB::table('peran_izin')->insertOrIgnore(['peran_id' => $id, 'izin' => 'ekspor.data_lengkap']);
        }
    }

    /**
     * Mencabut izin itu dari ketiga peran.
     */
    public function down(): void
    {
        $peran = DB::table('peran')->whereIn('kode', ['operator', 'kepala_ra', 'bendahara'])->pluck('id');
        DB::table('peran_izin')->whereIn('peran_id', $peran)->where('izin', 'ekspor.data_lengkap')->delete();
    }
};
