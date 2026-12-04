<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Calon menjadi Aktif (spec 4.5): penanda pengembalian kelebihan bayar pengunduran diri, yang ikut menurunkan nominal
 * tagihannya, sehingga pembatalan pengembalian itu tahu harus mengembalikan nominalnya (db pengembalian).
 */
return new class extends Migration
{
    /**
     * Menambah kolom `pengembalian.kelebihan_pengunduran`.
     */
    public function up(): void
    {
        Schema::table('pengembalian', function (Blueprint $table) {
            $table->boolean('kelebihan_pengunduran')->default(false)->after('alasan');
        });
    }

    /**
     * Menghapus kolomnya lagi.
     */
    public function down(): void
    {
        Schema::table('pengembalian', function (Blueprint $table) {
            $table->dropColumn('kelebihan_pengunduran');
        });
    }
};
