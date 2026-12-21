<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Toleransi telat dan pulang cepat disalin ke setiap catatan absensi pegawai, seperti jam resmi (Task 14.16,
 * keputusan 102). Catatan yang sudah ada mendapat 15 menit.
 */
return new class extends Migration
{
    /**
     * Menambah kolom `toleransi_menit` sesudah jam pulang resmi.
     */
    public function up(): void
    {
        Schema::table('absensi_pegawai', function (Blueprint $table) {
            $table->unsignedSmallInteger('toleransi_menit')->default(15)->after('jam_pulang_resmi');
        });
    }

    /**
     * Membuang kolom `toleransi_menit`.
     */
    public function down(): void
    {
        Schema::table('absensi_pegawai', function (Blueprint $table) {
            $table->dropColumn('toleransi_menit');
        });
    }
};
