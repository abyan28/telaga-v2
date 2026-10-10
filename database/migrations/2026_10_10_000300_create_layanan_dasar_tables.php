<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pengaturan sistem + riwayat, profil sekolah, penomoran, dan audit log (append-only).
     * `ringkasan_perubahan` berupa teks (JSON sebagai teks) agar tidak bergantung pada tipe JSON database (DEC-059).
     */
    public function up(): void
    {
        Schema::create('pengaturan_sistem', function (Blueprint $table) {
            $table->string('kunci', 100)->primary();
            $table->text('nilai')->nullable();
            $table->enum('tipe', ['integer', 'desimal', 'string', 'boolean']);
            $table->string('deskripsi', 255)->nullable();
            $table->unsignedBigInteger('id_pengguna_pengubah')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->foreign('id_pengguna_pengubah')->references('id_pengguna')->on('pengguna')->nullOnDelete();
        });

        Schema::create('riwayat_pengaturan_sistem', function (Blueprint $table) {
            $table->id('id_riwayat');
            $table->string('kunci', 100);
            $table->text('nilai_lama')->nullable();
            $table->text('nilai_baru')->nullable();
            $table->unsignedBigInteger('id_pengguna')->nullable();
            $table->dateTime('waktu');

            $table->index(['kunci', 'waktu']);
            $table->foreign('id_pengguna')->references('id_pengguna')->on('pengguna')->nullOnDelete();
        });

        Schema::create('profil_sekolah', function (Blueprint $table) {
            $table->id('id_profil_sekolah');
            $table->string('nama_sekolah', 150);
            $table->string('nsm', 12)->nullable();
            $table->string('npsn', 10)->nullable();
            $table->string('nomor_izin_operasional', 100)->nullable();
            $table->string('nama_yayasan', 150)->nullable();
            $table->text('alamat')->nullable();
            $table->string('nomor_telepon', 30)->nullable();
            $table->string('email', 190)->nullable();
            $table->unsignedBigInteger('id_pegawai_kepala')->nullable();
            $table->timestamps();

            $table->foreign('id_pegawai_kepala')->references('id_pegawai')->on('pegawai')->nullOnDelete();
        });

        Schema::create('penomoran', function (Blueprint $table) {
            $table->id('id_penomoran');
            $table->string('kode', 50);
            $table->smallInteger('tahun')->unsigned()->default(0);
            $table->unsignedInteger('nilai_terakhir')->default(0);
            $table->string('format', 100)->nullable();
            $table->timestamps();

            // tahun 0 = penomoran tanpa reset tahunan; UNIQUE tidak dapat memuat NULL ganda di MySQL
            $table->unique(['kode', 'tahun']);
        });

        Schema::create('audit_log', function (Blueprint $table) {
            $table->id('id_audit_log');
            $table->dateTime('waktu', 6);
            $table->unsignedBigInteger('id_pengguna')->nullable();
            $table->string('aksi', 100);
            $table->string('objek_tipe', 100);
            $table->string('objek_id', 64)->nullable();
            $table->enum('hasil', ['berhasil', 'gagal', 'ditolak']);
            $table->string('alamat_ip', 45)->nullable();
            $table->text('ringkasan_perubahan')->nullable();

            $table->index(['objek_tipe', 'objek_id']);
            $table->index(['id_pengguna', 'waktu']);
            $table->index('waktu');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_log');
        Schema::dropIfExists('penomoran');
        Schema::dropIfExists('profil_sekolah');
        Schema::dropIfExists('riwayat_pengaturan_sistem');
        Schema::dropIfExists('pengaturan_sistem');
    }
};
