<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Izin yang diberikan ke peran bawaan yang sudah ada (spec 11.14). */
    private const IZIN = [
        'operator' => ['keringanan.ajukan', 'tagihan.keringanan', 'ppdb.pengecualian_tunggakan'],
        'kepala_ra' => ['keringanan.setujui', 'tagihan.keringanan', 'ppdb.pengecualian_tunggakan'],
        'bendahara' => ['keringanan.ajukan'],
    ];

    /**
     * Memberi izin keringanan per murid, keringanan tagihan, dan pengecualian tunggakan PPDB ke peran bawaan yang sudah
     * ada. Pemasangan baru sudah mendapatnya dari PeranBawaan::izinBawaan(). Aman diulang.
     */
    public function up(): void
    {
        foreach (self::IZIN as $kode => $daftar) {
            $id = DB::table('peran')->where('kode', $kode)->value('id');

            if ($id === null) {
                continue;
            }

            foreach ($daftar as $izin) {
                DB::table('peran_izin')->insertOrIgnore(['peran_id' => $id, 'izin' => $izin]);
            }
        }
    }

    /**
     * Mencabut izin itu dari peran yang sama. `tagihan.keringanan` milik Bendahara tidak disentuh.
     */
    public function down(): void
    {
        foreach (self::IZIN as $kode => $daftar) {
            $id = DB::table('peran')->where('kode', $kode)->value('id');

            if ($id !== null) {
                DB::table('peran_izin')->where('peran_id', $id)->whereIn('izin', $daftar)->delete();
            }
        }
    }
};
