<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tanggal kegiatan foto galeri dihapus (Task 14.30, keputusan 153): hanya dipakai mengurutkan dan tampil di tabel.
 * Urutan galeri kini menurut waktu unggah.
 */
return new class extends Migration
{
    /**
     * Menghapus indeks dan kolom `tanggal_kegiatan`. Tanggal yang sudah ada hilang dan tidak memengaruhi apa pun.
     */
    public function up(): void
    {
        Schema::table('foto_galeri', function (Blueprint $table): void {
            $table->dropIndex(['tanggal_kegiatan']);
            $table->dropColumn('tanggal_kegiatan');
        });
    }

    /**
     * Mengembalikan kolom dengan tanggal unggah sebagai isinya, karena tanggal kegiatan semula tidak dapat dipulihkan.
     */
    public function down(): void
    {
        Schema::table('foto_galeri', function (Blueprint $table): void {
            $table->date('tanggal_kegiatan')->nullable()->after('nama_kegiatan');
        });

        DB::table('foto_galeri')->update(['tanggal_kegiatan' => DB::raw('DATE(created_at)')]);

        Schema::table('foto_galeri', function (Blueprint $table): void {
            $table->date('tanggal_kegiatan')->nullable(false)->change();
            $table->index('tanggal_kegiatan');
        });
    }
};
