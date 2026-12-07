<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pengumuman ke wali (alur 8, db pengumuman, lampiran_pengumuman, penerima_pengumuman).
 */
return new class extends Migration
{
    /**
     * Membuat tiga tabel pengumuman.
     */
    public function up(): void
    {
        Schema::create('pengumuman', function (Blueprint $table) {
            $table->id();
            $table->string('judul', 150);
            $table->text('isi');
            $table->string('sasaran', 15);
            $table->json('sasaran_rincian')->nullable();
            $table->boolean('kirim_email')->default(false);
            $table->string('status', 10)->default('draf');
            $table->foreignId('dibuat_oleh_id')->constrained('akun')->restrictOnDelete();
            $table->dateTime('terbit_pada')->nullable();
            $table->dateTime('diperbarui_pada')->nullable();
            $table->foreignId('ditarik_oleh_id')->nullable()->constrained('akun')->restrictOnDelete();
            $table->dateTime('ditarik_pada')->nullable();
            $table->timestamps();

            $table->index(['status', 'terbit_pada']);
        });

        Schema::create('lampiran_pengumuman', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengumuman_id')->constrained('pengumuman')->cascadeOnDelete();
            $table->string('berkas', 255);
            $table->string('nama_berkas_asli', 255);
            $table->string('jenis_berkas', 100);
            $table->unsignedInteger('ukuran');
            $table->unsignedTinyInteger('urutan');
            $table->timestamps();
        });

        Schema::create('penerima_pengumuman', function (Blueprint $table) {
            $table->foreignId('pengumuman_id')->constrained('pengumuman')->restrictOnDelete();
            $table->foreignId('akun_id')->constrained('akun')->restrictOnDelete();
            $table->dateTime('dibaca_pada')->nullable();

            $table->primary(['pengumuman_id', 'akun_id']);
            $table->index(['akun_id', 'pengumuman_id']);
        });
    }

    /**
     * Menghapus tiga tabel.
     */
    public function down(): void
    {
        Schema::dropIfExists('penerima_pengumuman');
        Schema::dropIfExists('lampiran_pengumuman');
        Schema::dropIfExists('pengumuman');
    }
};
