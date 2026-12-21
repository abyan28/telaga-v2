<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menghapus kolom `urutan` jenis ketidakhadiran (Task 14.17). Kolom rekap dan pilihan kini mengikuti urutan dibuat.
 */
return new class extends Migration
{
    /**
     * Menghapus kolom.
     */
    public function up(): void
    {
        Schema::table('jenis_ketidakhadiran', fn (Blueprint $table) => $table->dropColumn('urutan'));
    }

    /**
     * Mengembalikan kolom dan mengisinya menurut urutan dibuat.
     */
    public function down(): void
    {
        Schema::table('jenis_ketidakhadiran', fn (Blueprint $table) => $table->unsignedTinyInteger('urutan')->default(0)->after('batas_hari_tanpa_bukti'));

        foreach (DB::table('jenis_ketidakhadiran')->orderBy('id')->pluck('id')->values() as $nomor => $id) {
            DB::table('jenis_ketidakhadiran')->where('id', $id)->update(['urutan' => min($nomor + 1, 255)]);
        }
    }
};
