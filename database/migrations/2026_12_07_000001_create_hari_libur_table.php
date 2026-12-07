<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Daftar hari libur sekolah (alur 8, db hari_libur). Berlaku untuk semua kelas. Boleh dihapus permanen.
 */
return new class extends Migration
{
    /**
     * Membuat tabel `hari_libur`.
     */
    public function up(): void
    {
        Schema::create('hari_libur', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->string('keterangan', 150);
            $table->boolean('pegawai_tetap_masuk')->default(false);
            $table->foreignId('dibuat_oleh_id')->constrained('akun')->restrictOnDelete();
            $table->timestamps();

            $table->index(['tanggal_mulai', 'tanggal_selesai']);
        });
    }

    /**
     * Menghapus tabel `hari_libur`.
     */
    public function down(): void
    {
        Schema::dropIfExists('hari_libur');
    }
};
