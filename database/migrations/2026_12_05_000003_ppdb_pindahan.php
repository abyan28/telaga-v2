<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pendaftaran pindahan (spec 4.4): jatuh tempo biaya penerimaan yang diisi Operator, karena jatuh tempo di periode PPDB
 * bisa sudah lewat (alur 5, Murid pindahan; db pendaftaran).
 */
return new class extends Migration
{
    /**
     * Menambah kolom `pendaftaran.jatuh_tempo_penerimaan`.
     */
    public function up(): void
    {
        Schema::table('pendaftaran', function (Blueprint $table) {
            $table->date('jatuh_tempo_penerimaan')->nullable()->after('total_biaya_penerimaan');
        });
    }

    /**
     * Menghapus kolomnya lagi.
     */
    public function down(): void
    {
        Schema::table('pendaftaran', function (Blueprint $table) {
            $table->dropColumn('jatuh_tempo_penerimaan');
        });
    }
};
