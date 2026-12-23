<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Task 14.31: surat dibuat dari berkas Word. Template HTML, isi HTML, ukuran kertas, dan salinan isi terbit diganti
 * kolom lokasi berkas Word. Sistem belum dipakai, jadi surat dan jenis surat lama dihapus, tidak dipindahkan.
 */
return new class extends Migration
{
    /**
     * Mengganti kolom HTML dengan kolom berkas Word.
     */
    public function up(): void
    {
        DB::table('surat')->delete();
        DB::table('jenis_surat')->delete();

        Schema::table('jenis_surat', function (Blueprint $table) {
            $table->dropColumn(['template', 'ukuran_kertas']);
        });
        Schema::table('jenis_surat', function (Blueprint $table) {
            $table->string('template')->nullable()->after('sumber_data');
            $table->json('penanda')->nullable()->after('template');
        });

        Schema::table('surat', function (Blueprint $table) {
            $table->dropColumn(['isi', 'ukuran_kertas', 'isi_terbit']);
        });
        Schema::table('surat', function (Blueprint $table) {
            $table->string('berkas')->after('pegawai_id');
            $table->json('penanda')->nullable()->after('berkas');
            $table->string('berkas_terbit')->nullable()->after('penanda_tangan_id');
            $table->json('data_terbit')->nullable()->after('berkas_terbit');
        });
    }

    /**
     * Mengembalikan kolom HTML. Berkas Word tidak dipindahkan balik.
     */
    public function down(): void
    {
        DB::table('surat')->delete();
        DB::table('jenis_surat')->delete();

        Schema::table('surat', function (Blueprint $table) {
            $table->dropColumn(['berkas', 'penanda', 'berkas_terbit', 'data_terbit']);
        });
        Schema::table('surat', function (Blueprint $table) {
            $table->mediumText('isi')->after('pegawai_id');
            $table->string('ukuran_kertas', 5)->default('a4')->after('isi');
            $table->json('isi_terbit')->nullable()->after('penanda_tangan_id');
        });

        Schema::table('jenis_surat', function (Blueprint $table) {
            $table->dropColumn(['template', 'penanda']);
        });
        Schema::table('jenis_surat', function (Blueprint $table) {
            $table->mediumText('template')->after('sumber_data');
            $table->string('ukuran_kertas', 5)->default('a4')->after('template');
        });
    }
};
