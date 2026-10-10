<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Dokumen = metadata bisnis; versi_dokumen = berkas fisik + status; verifikasi per versi (BR-DOK-001..003, 008).
     * Junction konteks (dokumen_siswa, dokumen_pendaftaran, dst.) ditambahkan bersama modul terkait (BR-DOK-004).
     */
    public function up(): void
    {
        Schema::create('jenis_dokumen', function (Blueprint $table) {
            $table->id('id_jenis_dokumen');
            $table->string('kode', 50)->unique();
            $table->string('nama', 100);
            $table->enum('kategori_berkas', ['dokumen', 'gambar'])->default('dokumen');
            $table->unsignedSmallInteger('maks_ukuran_kb')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('dokumen', function (Blueprint $table) {
            $table->id('id_dokumen');
            $table->unsignedBigInteger('id_jenis_dokumen');
            $table->string('judul', 150);
            $table->unsignedBigInteger('id_pengguna_pemilik');
            $table->timestamps();

            $table->foreign('id_jenis_dokumen')->references('id_jenis_dokumen')->on('jenis_dokumen')->restrictOnDelete();
            $table->foreign('id_pengguna_pemilik')->references('id_pengguna')->on('pengguna')->restrictOnDelete();
        });

        Schema::create('versi_dokumen', function (Blueprint $table) {
            $table->id('id_versi_dokumen');
            $table->unsignedBigInteger('id_dokumen');
            $table->unsignedInteger('nomor_versi');
            $table->enum('status', ['diunggah', 'menunggu_verifikasi', 'disetujui', 'ditolak', 'kedaluwarsa'])->default('menunggu_verifikasi');
            $table->string('disk', 30);
            $table->string('kunci_penyimpanan', 255);
            $table->string('nama_asli', 255);
            $table->string('mime_terdeteksi', 100);
            $table->unsignedInteger('ukuran_byte');
            $table->string('hash_sha256', 64)->nullable();
            $table->unsignedBigInteger('id_pengguna_pengunggah');
            $table->timestamps();

            $table->unique(['id_dokumen', 'nomor_versi']);
            $table->foreign('id_dokumen')->references('id_dokumen')->on('dokumen')->restrictOnDelete();
            $table->foreign('id_pengguna_pengunggah')->references('id_pengguna')->on('pengguna')->restrictOnDelete();
        });

        Schema::create('verifikasi_dokumen', function (Blueprint $table) {
            $table->id('id_verifikasi_dokumen');
            $table->unsignedBigInteger('id_versi_dokumen');
            $table->unsignedBigInteger('id_pengguna_pemeriksa');
            $table->enum('status', ['disetujui', 'ditolak']);
            $table->text('catatan')->nullable();
            $table->dateTime('waktu');

            $table->foreign('id_versi_dokumen')->references('id_versi_dokumen')->on('versi_dokumen')->restrictOnDelete();
            $table->foreign('id_pengguna_pemeriksa')->references('id_pengguna')->on('pengguna')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('verifikasi_dokumen');
        Schema::dropIfExists('versi_dokumen');
        Schema::dropIfExists('dokumen');
        Schema::dropIfExists('jenis_dokumen');
    }
};
