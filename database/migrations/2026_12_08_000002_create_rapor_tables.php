<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rapor dan isiannya (alur 9, db kokurikuler_kelas, foto_kegiatan, rapor, rapor_capaian, rapor_panca_cinta,
 * rapor_lampiran). `rapor_lampiran.foto_kegiatan_id` satu-satunya relasi dengan SET NULL: foto yang hanya dipakai
 * draf boleh dihapus.
 */
return new class extends Migration
{
    /**
     * Membuat keenam tabel.
     */
    public function up(): void
    {
        Schema::create('kokurikuler_kelas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kelas_id')->constrained('kelas')->restrictOnDelete();
            $table->foreignId('semester_id')->constrained('semester')->restrictOnDelete();
            $table->text('uraian');
            $table->foreignId('diubah_oleh_id')->constrained('akun')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['kelas_id', 'semester_id']);
        });

        Schema::create('foto_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kelas_id')->constrained('kelas')->restrictOnDelete();
            $table->foreignId('semester_id')->constrained('semester')->restrictOnDelete();
            $table->string('berkas', 255);
            $table->unsignedInteger('ukuran');
            $table->string('keterangan', 150)->nullable();
            $table->foreignId('diunggah_oleh_id')->constrained('akun')->restrictOnDelete();
            $table->timestamps();

            $table->index(['kelas_id', 'semester_id']);
        });

        Schema::create('rapor', function (Blueprint $table) {
            $table->id();
            $table->foreignId('murid_id')->constrained('murid')->restrictOnDelete();
            $table->foreignId('semester_id')->constrained('semester')->restrictOnDelete();
            $table->foreignId('kelas_id')->constrained('kelas')->restrictOnDelete();
            $table->unsignedTinyInteger('versi')->default(1);
            $table->string('status', 15)->default('draf');
            $table->text('capaian_kokurikuler')->nullable();
            $table->text('refleksi_guru')->nullable();
            $table->foreignId('diajukan_oleh_id')->nullable()->constrained('akun')->restrictOnDelete();
            $table->dateTime('diajukan_pada')->nullable();
            $table->text('catatan_pengembalian')->nullable();
            $table->foreignId('disetujui_oleh_id')->nullable()->constrained('akun')->restrictOnDelete();
            $table->dateTime('terbit_pada')->nullable();
            $table->string('alasan_revisi', 255)->nullable();
            $table->foreignId('dibuka_oleh_id')->nullable()->constrained('akun')->restrictOnDelete();
            $table->json('isi_terbit')->nullable();
            $table->dateTime('email_dikirim_pada')->nullable();
            $table->timestamps();

            $table->unique(['murid_id', 'semester_id', 'versi']);
            $table->index(['kelas_id', 'semester_id', 'status']);
        });

        Schema::create('rapor_capaian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rapor_id')->constrained('rapor')->restrictOnDelete();
            $table->foreignId('butir_capaian_id')->constrained('butir_capaian')->restrictOnDelete();
            $table->string('tingkat', 3);
            $table->timestamps();

            $table->unique(['rapor_id', 'butir_capaian_id']);
        });

        Schema::create('rapor_panca_cinta', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rapor_id')->constrained('rapor')->restrictOnDelete();
            $table->foreignId('aspek_id')->constrained('daftar_rapor')->restrictOnDelete();
            $table->foreignId('predikat_id')->nullable()->constrained('daftar_rapor')->restrictOnDelete();
            $table->text('deskripsi')->nullable();
            $table->timestamps();

            $table->unique(['rapor_id', 'aspek_id']);
        });

        Schema::create('rapor_lampiran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rapor_id')->constrained('rapor')->restrictOnDelete();
            $table->foreignId('dimensi_id')->constrained('daftar_rapor')->restrictOnDelete();
            $table->text('capaian')->nullable();
            $table->foreignId('foto_kegiatan_id')->nullable()->constrained('foto_kegiatan')->nullOnDelete();
            $table->timestamps();

            $table->unique(['rapor_id', 'dimensi_id']);
            $table->index('foto_kegiatan_id');
        });
    }

    /**
     * Menghapus keenam tabel.
     */
    public function down(): void
    {
        Schema::dropIfExists('rapor_lampiran');
        Schema::dropIfExists('rapor_panca_cinta');
        Schema::dropIfExists('rapor_capaian');
        Schema::dropIfExists('rapor');
        Schema::dropIfExists('foto_kegiatan');
        Schema::dropIfExists('kokurikuler_kelas');
    }
};
