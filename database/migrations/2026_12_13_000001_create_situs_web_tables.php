<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Membuat tabel berita dan foto galeri situs web (docs/database.md, Situs web).
     */
    public function up(): void
    {
        Schema::create('berita', function (Blueprint $table): void {
            $table->id();
            $table->string('judul', 150);
            $table->string('slug', 170)->unique();
            $table->string('foto_sampul')->nullable();
            $table->text('isi');
            $table->string('status', 10)->default('draf');
            $table->dateTime('terbit_pada')->nullable();
            $table->foreignId('dibuat_oleh_id')->constrained('akun')->restrictOnDelete();
            $table->timestamps();

            $table->index(['status', 'terbit_pada']);
        });

        Schema::create('foto_galeri', function (Blueprint $table): void {
            $table->id();
            $table->string('berkas');
            $table->unsignedInteger('ukuran');
            $table->string('nama_kegiatan', 150);
            $table->date('tanggal_kegiatan');
            $table->foreignId('diunggah_oleh_id')->constrained('akun')->restrictOnDelete();
            $table->timestamps();

            $table->index('tanggal_kegiatan');
        });
    }

    /**
     * Menghapus tabel situs web.
     */
    public function down(): void
    {
        Schema::dropIfExists('foto_galeri');
        Schema::dropIfExists('berita');
    }
};
