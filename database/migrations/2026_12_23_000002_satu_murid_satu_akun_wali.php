<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Satu murid hanya tertaut ke satu akun wali (Task 14.13, keputusan 137). Tautan ganda yang sudah ada dirapikan
     * dulu: yang dipertahankan akun Aktif lebih dulu, lalu id akun terkecil. Akun yang tidak lagi punya anak kehilangan
     * peran Wali, sama seperti LepasWali. Izin baru `akun_wali.lihat` diberikan ke Operator dan Kepala RA. Aman diulang.
     */
    public function up(): void
    {
        $peranWali = DB::table('peran')->where('kode', 'wali')->value('id');

        $ganda = DB::table('wali_murid')->select('murid_id')->groupBy('murid_id')->havingRaw('COUNT(*) > 1')->pluck('murid_id');

        foreach ($ganda as $muridId) {
            $tautan = DB::table('wali_murid')
                ->join('akun', 'akun.id', '=', 'wali_murid.akun_id')
                ->where('wali_murid.murid_id', $muridId)
                ->orderByRaw("akun.status = 'aktif' DESC")
                ->orderBy('akun.id')
                ->pluck('wali_murid.akun_id');

            foreach ($tautan->slice(1) as $akunId) {
                DB::table('wali_murid')->where('murid_id', $muridId)->where('akun_id', $akunId)->delete();

                if ($peranWali !== null && DB::table('wali_murid')->where('akun_id', $akunId)->doesntExist()) {
                    DB::table('akun_peran')->where('akun_id', $akunId)->where('peran_id', $peranWali)->delete();
                }
            }
        }

        Schema::table('wali_murid', function (Blueprint $table) {
            $table->unique('murid_id', 'wali_murid_murid_id_unique');
        });

        Schema::table('wali_murid', function (Blueprint $table) {
            $table->dropIndex('wali_murid_murid_id_index');
        });

        foreach (['operator', 'kepala_ra'] as $kode) {
            $id = DB::table('peran')->where('kode', $kode)->value('id');

            if ($id !== null) {
                DB::table('peran_izin')->insertOrIgnore(['peran_id' => $id, 'izin' => 'akun_wali.lihat']);
            }
        }
    }

    /**
     * Mengembalikan indeks biasa pada `murid_id` dan mencabut izin `akun_wali.lihat`. Tautan yang dirapikan tidak kembali.
     */
    public function down(): void
    {
        Schema::table('wali_murid', function (Blueprint $table) {
            $table->index('murid_id', 'wali_murid_murid_id_index');
        });

        Schema::table('wali_murid', function (Blueprint $table) {
            $table->dropUnique('wali_murid_murid_id_unique');
        });

        DB::table('peran_izin')->where('izin', 'akun_wali.lihat')->delete();
    }
};
