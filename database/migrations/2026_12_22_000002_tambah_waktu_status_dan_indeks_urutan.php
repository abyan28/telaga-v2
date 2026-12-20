<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Waktu status akhir untuk urutan bawaan tabel bertab (Task 14.7): `pembayaran.ditolak_pada` dan `tagihan.lunas_pada`,
     * beserta indeks (status, kolom waktu) pada tabel yang urutannya bergantung pada status. Baris yang sudah ada diisi
     * dari data terdekat: pembayaran ditolak memakai `updated_at`, tagihan lunas memakai waktu pembayaran Sah terakhir
     * (atau `updated_at` bila lunas karena keringanan).
     */
    public function up(): void
    {
        Schema::table('pembayaran', function (Blueprint $table) {
            $table->timestamp('ditolak_pada')->nullable()->after('alasan_tolak');
            $table->index(['status', 'sah_pada']);
            $table->index(['status', 'ditolak_pada']);
            $table->index(['status', 'dibatalkan_pada']);
        });

        Schema::table('tagihan', function (Blueprint $table) {
            $table->timestamp('lunas_pada')->nullable()->after('status');
            $table->index(['status', 'lunas_pada']);
            $table->index(['status', 'dibatalkan_pada']);
            $table->index(['status', 'created_at']);
        });

        Schema::table('surat', function (Blueprint $table) {
            $table->index(['status', 'terbit_pada']);
            $table->index(['status', 'dibatalkan_pada']);
        });

        Schema::table('pengajuan_izin', function (Blueprint $table) {
            $table->index(['status', 'created_at']);
            $table->index(['status', 'diproses_pada']);
        });

        Schema::table('pengajuan_ketidakhadiran', function (Blueprint $table) {
            $table->index(['status', 'diproses_pada']);
        });

        Schema::table('pengumuman', function (Blueprint $table) {
            $table->index(['status', 'ditarik_pada']);
        });

        Schema::table('pengembalian', function (Blueprint $table) {
            $table->index(['status', 'created_at']);
        });

        Schema::table('transaksi_kas', function (Blueprint $table) {
            $table->index('created_at');
        });

        DB::table('pembayaran')->where('status', 'ditolak')->update(['ditolak_pada' => DB::raw('updated_at')]);

        DB::table('tagihan')->where('status', 'lunas')->update([
            'lunas_pada' => DB::raw('COALESCE((SELECT MAX(p.sah_pada) FROM pembayaran_tagihan pt JOIN pembayaran p ON p.id = pt.pembayaran_id WHERE pt.tagihan_id = tagihan.id AND p.status = \'sah\'), tagihan.updated_at)'),
        ]);
    }

    /**
     * Menghapus kolom dan indeks urutan.
     */
    public function down(): void
    {
        Schema::table('transaksi_kas', fn (Blueprint $table) => $table->dropIndex(['created_at']));
        Schema::table('pengembalian', fn (Blueprint $table) => $table->dropIndex(['status', 'created_at']));
        Schema::table('pengumuman', fn (Blueprint $table) => $table->dropIndex(['status', 'ditarik_pada']));
        Schema::table('pengajuan_ketidakhadiran', fn (Blueprint $table) => $table->dropIndex(['status', 'diproses_pada']));
        Schema::table('pengajuan_izin', function (Blueprint $table) {
            $table->dropIndex(['status', 'created_at']);
            $table->dropIndex(['status', 'diproses_pada']);
        });

        Schema::table('surat', function (Blueprint $table) {
            $table->dropIndex(['status', 'terbit_pada']);
            $table->dropIndex(['status', 'dibatalkan_pada']);
        });

        Schema::table('tagihan', function (Blueprint $table) {
            $table->dropIndex(['status', 'lunas_pada']);
            $table->dropIndex(['status', 'dibatalkan_pada']);
            $table->dropIndex(['status', 'created_at']);
            $table->dropColumn('lunas_pada');
        });

        Schema::table('pembayaran', function (Blueprint $table) {
            $table->dropIndex(['status', 'sah_pada']);
            $table->dropIndex(['status', 'ditolak_pada']);
            $table->dropIndex(['status', 'dibatalkan_pada']);
            $table->dropColumn('ditolak_pada');
        });
    }
};
