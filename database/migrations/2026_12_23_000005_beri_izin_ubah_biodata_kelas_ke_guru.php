<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Memberi izin `murid.ubah_kelas` (wali kelas mengubah biodata murid kelasnya, Task 14.23) kepada peran bawaan Guru
     * yang sudah ada. Pemasangan baru sudah mendapatnya dari PeranBawaan::izinBawaan(). Aman diulang.
     */
    public function up(): void
    {
        foreach (DB::table('peran')->where('kode', 'guru')->pluck('id') as $id) {
            DB::table('peran_izin')->insertOrIgnore(['peran_id' => $id, 'izin' => 'murid.ubah_kelas']);
        }
    }

    /**
     * Mencabut izin itu dari semua peran, karena kodenya tidak dikenal lagi sebelum Task 14.23.
     */
    public function down(): void
    {
        DB::table('peran_izin')->where('izin', 'murid.ubah_kelas')->delete();
    }
};
