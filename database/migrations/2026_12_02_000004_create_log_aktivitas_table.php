<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Membuat tabel log_aktivitas (docs/database.md). Baris hanya ditambah, tidak pernah
     * diubah atau dihapus, sehingga tabel ini hanya punya created_at.
     */
    public function up(): void
    {
        Schema::create('log_aktivitas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('akun_id')->nullable()->constrained('akun')->restrictOnDelete();
            $table->string('aksi', 50);
            $table->string('subjek_tipe', 50)->nullable();
            $table->unsignedBigInteger('subjek_id')->nullable();
            $table->text('keterangan');
            $table->json('nilai_lama')->nullable();
            $table->json('nilai_baru')->nullable();
            $table->json('data_tambahan')->nullable();
            $table->char('kode_kelompok', 36)->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->dateTime('created_at');

            $table->index(['subjek_tipe', 'subjek_id']);
            $table->index(['akun_id', 'created_at']);
            $table->index('created_at');
            $table->index('kode_kelompok');
            $table->index('aksi');
        });
    }

    /**
     * Menghapus tabel log_aktivitas.
     */
    public function down(): void
    {
        Schema::dropIfExists('log_aktivitas');
    }
};
