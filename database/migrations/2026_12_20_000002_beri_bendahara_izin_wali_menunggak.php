<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Memberi Bendahara izin mengizinkan wali menunggak mengirim formulir PPDB (Task 12.16). Pemasangan baru sudah
     * mendapatnya dari PeranBawaan::izinBawaan(). Aman diulang.
     */
    public function up(): void
    {
        $id = DB::table('peran')->where('kode', 'bendahara')->value('id');

        if ($id !== null) {
            DB::table('peran_izin')->insertOrIgnore(['peran_id' => $id, 'izin' => 'ppdb.pengecualian_tunggakan']);
        }
    }

    /**
     * Mencabut izin itu dari Bendahara.
     */
    public function down(): void
    {
        $id = DB::table('peran')->where('kode', 'bendahara')->value('id');

        if ($id !== null) {
            DB::table('peran_izin')->where('peran_id', $id)->where('izin', 'ppdb.pengecualian_tunggakan')->delete();
        }
    }
};
