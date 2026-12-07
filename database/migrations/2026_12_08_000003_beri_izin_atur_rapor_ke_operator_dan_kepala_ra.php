<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Memberi izin `rapor.atur` kepada peran bawaan Operator dan Kepala RA yang sudah ada (keputusan pemilik projek,
     * 2026-12-07). Pemasangan baru sudah mendapatnya dari PeranBawaan::izinBawaan(). Aman diulang.
     */
    public function up(): void
    {
        $peran = DB::table('peran')->whereIn('kode', ['operator', 'kepala_ra'])->pluck('id');

        foreach ($peran as $id) {
            DB::table('peran_izin')->insertOrIgnore(['peran_id' => $id, 'izin' => 'rapor.atur']);
        }
    }

    /**
     * Mencabut izin itu dari kedua peran.
     */
    public function down(): void
    {
        $peran = DB::table('peran')->whereIn('kode', ['operator', 'kepala_ra'])->pluck('id');
        DB::table('peran_izin')->whereIn('peran_id', $peran)->where('izin', 'rapor.atur')->delete();
    }
};
