<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel minimum yang dibutuhkan lingkup data (Task 1.13): hubungan wali-anak, penempatan siswa ke kelas,
     * dan penugasan guru ke kelas (DEC-046). Definisi mengikuti data-dictionary.md §1-§2; aturan bisnis
     * lengkap (aktivasi tahun ajaran tunggal, wizard, tumpang tindih penempatan) dikerjakan di Tahap 2.
     */
    public function up(): void
    {
        Schema::create('tahun_ajaran', function (Blueprint $table) {
            $table->id('id_tahun_ajaran');
            $table->string('nama', 20)->unique();
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->enum('status', ['direncanakan', 'aktif', 'selesai'])->default('direncanakan');
            $table->unsignedBigInteger('dibuat_dari')->nullable();
            $table->timestamps();

            $table->foreign('dibuat_dari')->references('id_tahun_ajaran')->on('tahun_ajaran')->nullOnDelete();
        });

        Schema::create('periode_pembelajaran', function (Blueprint $table) {
            $table->id('id_periode_pembelajaran');
            $table->unsignedBigInteger('id_tahun_ajaran');
            $table->string('kode', 20);
            $table->string('nama', 50);
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->date('tanggal_cutoff_rapor');
            $table->enum('status', ['direncanakan', 'aktif', 'selesai'])->default('direncanakan');
            $table->timestamps();

            $table->unique(['id_tahun_ajaran', 'kode']);
            $table->foreign('id_tahun_ajaran')->references('id_tahun_ajaran')->on('tahun_ajaran')->restrictOnDelete();
        });

        Schema::create('ruangan', function (Blueprint $table) {
            $table->id('id_ruangan');
            $table->string('kode', 20)->unique();
            $table->string('nama', 100);
            $table->unsignedSmallInteger('kapasitas')->nullable();
            $table->enum('status', ['aktif', 'nonaktif'])->default('aktif');
            $table->timestamps();
        });

        Schema::create('kelas', function (Blueprint $table) {
            $table->id('id_kelas');
            $table->unsignedBigInteger('id_tahun_ajaran');
            $table->string('nama', 50);
            $table->string('tingkat', 30)->nullable();
            $table->string('fase', 30)->default('Fondasi');
            $table->unsignedSmallInteger('kapasitas')->nullable();
            $table->unsignedBigInteger('id_ruangan')->nullable();
            $table->unsignedBigInteger('disalin_dari')->nullable();
            $table->enum('status', ['aktif', 'nonaktif'])->default('aktif');
            $table->timestamps();

            $table->unique(['id_tahun_ajaran', 'nama']);
            $table->foreign('id_tahun_ajaran')->references('id_tahun_ajaran')->on('tahun_ajaran')->restrictOnDelete();
            $table->foreign('id_ruangan')->references('id_ruangan')->on('ruangan')->nullOnDelete();
            $table->foreign('disalin_dari')->references('id_kelas')->on('kelas')->nullOnDelete();
        });

        Schema::create('jenis_penugasan', function (Blueprint $table) {
            $table->id('id_jenis_penugasan');
            $table->string('kode', 30)->unique();
            $table->string('nama', 100);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('penugasan_akademik', function (Blueprint $table) {
            $table->id('id_penugasan_akademik');
            $table->unsignedBigInteger('id_pegawai');
            $table->unsignedBigInteger('id_kelas');
            $table->unsignedBigInteger('id_jenis_penugasan');
            $table->unsignedBigInteger('id_periode_pembelajaran')->nullable();
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai')->nullable();
            $table->timestamps();

            $table->index(['id_pegawai', 'tanggal_mulai']);
            $table->foreign('id_pegawai')->references('id_pegawai')->on('pegawai')->restrictOnDelete();
            $table->foreign('id_kelas')->references('id_kelas')->on('kelas')->restrictOnDelete();
            $table->foreign('id_jenis_penugasan')->references('id_jenis_penugasan')->on('jenis_penugasan')->restrictOnDelete();
            $table->foreign('id_periode_pembelajaran')->references('id_periode_pembelajaran')->on('periode_pembelajaran')->nullOnDelete();
        });

        Schema::create('riwayat_penempatan_siswa', function (Blueprint $table) {
            $table->id('id_riwayat_penempatan_siswa');
            $table->unsignedBigInteger('id_siswa');
            $table->unsignedBigInteger('id_kelas');
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai')->nullable();
            $table->string('alasan_perpindahan', 255)->nullable();
            $table->enum('status', ['aktif', 'selesai'])->default('aktif');
            $table->unsignedBigInteger('id_pengguna')->nullable();
            $table->timestamps();

            $table->index(['id_siswa', 'status']);
            $table->index(['id_kelas', 'status']);
            $table->foreign('id_siswa')->references('id_siswa')->on('siswa')->restrictOnDelete();
            $table->foreign('id_kelas')->references('id_kelas')->on('kelas')->restrictOnDelete();
            $table->foreign('id_pengguna')->references('id_pengguna')->on('pengguna')->nullOnDelete();
        });

        Schema::create('hubungan_siswa_wali', function (Blueprint $table) {
            $table->id('id_hubungan_siswa_wali');
            $table->unsignedBigInteger('id_siswa');
            $table->unsignedBigInteger('id_profil_wali');
            $table->enum('jenis_hubungan', ['ayah', 'ibu', 'wali_lain']);
            $table->boolean('wali_utama')->default(false);
            $table->boolean('kontak_darurat')->default(false);
            $table->enum('status_verifikasi', ['menunggu', 'terverifikasi', 'ditolak'])->default('menunggu');
            $table->enum('dasar_verifikasi', ['penerimaan_ppdb', 'bukti_dokumen'])->nullable();
            $table->unsignedBigInteger('id_dokumen_bukti')->nullable();
            $table->unsignedBigInteger('id_pengguna_verifikator')->nullable();
            $table->dateTime('diverifikasi_pada')->nullable();
            $table->timestamps();

            $table->unique(['id_siswa', 'id_profil_wali']);
            $table->foreign('id_siswa')->references('id_siswa')->on('siswa')->restrictOnDelete();
            $table->foreign('id_profil_wali')->references('id_profil_wali')->on('profil_wali')->restrictOnDelete();
            $table->foreign('id_dokumen_bukti')->references('id_dokumen')->on('dokumen')->nullOnDelete();
            $table->foreign('id_pengguna_verifikator')->references('id_pengguna')->on('pengguna')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hubungan_siswa_wali');
        Schema::dropIfExists('riwayat_penempatan_siswa');
        Schema::dropIfExists('penugasan_akademik');
        Schema::dropIfExists('jenis_penugasan');
        Schema::dropIfExists('kelas');
        Schema::dropIfExists('ruangan');
        Schema::dropIfExists('periode_pembelajaran');
        Schema::dropIfExists('tahun_ajaran');
    }
};
