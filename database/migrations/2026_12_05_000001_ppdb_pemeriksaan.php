<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pemeriksaan PPDB (spec 4.3): tagihan biaya pendaftaran boleh tanpa murid sampai anak diterima, dan dasar hitung persen
 * biaya penerimaan disimpan di pendaftaran (db tagihan, pendaftaran).
 */
return new class extends Migration
{
    /**
     * `tagihan.murid_id` boleh kosong asalkan tagihan tertaut ke pendaftaran, dan kolom `pendaftaran.total_biaya_penerimaan`.
     */
    public function up(): void
    {
        Schema::table('tagihan', function (Blueprint $table) {
            $table->dropForeign(['murid_id']);
        });

        Schema::table('tagihan', function (Blueprint $table) {
            $table->unsignedBigInteger('murid_id')->nullable()->change();
            $table->foreign('murid_id')->references('id')->on('murid')->restrictOnDelete();
        });

        DB::statement('ALTER TABLE tagihan ADD CONSTRAINT tagihan_pemilik_check CHECK (murid_id IS NOT NULL OR pendaftaran_id IS NOT NULL)');

        Schema::table('pendaftaran', function (Blueprint $table) {
            $table->bigInteger('total_biaya_penerimaan')->nullable()->after('nominal_potongan');
        });
    }

    /**
     * Mengembalikan kolom seperti semula. Gagal jika sudah ada tagihan tanpa murid.
     */
    public function down(): void
    {
        Schema::table('pendaftaran', function (Blueprint $table) {
            $table->dropColumn('total_biaya_penerimaan');
        });

        DB::statement('ALTER TABLE tagihan DROP CONSTRAINT tagihan_pemilik_check');

        Schema::table('tagihan', function (Blueprint $table) {
            $table->dropForeign(['murid_id']);
        });

        Schema::table('tagihan', function (Blueprint $table) {
            $table->unsignedBigInteger('murid_id')->nullable(false)->change();
            $table->foreign('murid_id')->references('id')->on('murid')->restrictOnDelete();
        });
    }
};
