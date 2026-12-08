<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Membuat tabel surat keluar (docs/database.md, bagian surat).
     */
    public function up(): void
    {
        Schema::create('surat', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('jenis_surat_id')->constrained('jenis_surat')->restrictOnDelete();
            $table->foreignId('murid_id')->nullable()->constrained('murid')->restrictOnDelete();
            $table->foreignId('pegawai_id')->nullable()->constrained('akun')->restrictOnDelete();
            $table->mediumText('isi');
            $table->string('ukuran_kertas', 5);
            $table->string('status', 10)->default('draf');
            $table->string('nomor', 60)->nullable()->unique();
            $table->date('tanggal_surat')->nullable();
            $table->foreignId('penanda_tangan_id')->nullable()->constrained('akun')->restrictOnDelete();
            $table->json('isi_terbit')->nullable();
            $table->string('pindaian')->nullable();
            $table->foreignId('dibuat_oleh_id')->constrained('akun')->restrictOnDelete();
            $table->foreignId('diterbitkan_oleh_id')->nullable()->constrained('akun')->restrictOnDelete();
            $table->dateTime('terbit_pada')->nullable();
            $table->string('alasan_batal', 255)->nullable();
            $table->foreignId('dibatalkan_oleh_id')->nullable()->constrained('akun')->restrictOnDelete();
            $table->dateTime('dibatalkan_pada')->nullable();
            $table->timestamps();

            $table->index(['status', 'tanggal_surat']);
        });
    }

    /**
     * Menghapus tabel surat.
     */
    public function down(): void
    {
        Schema::dropIfExists('surat');
    }
};
