<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kode_verifikasi', function (Blueprint $table) {
            $table->id('id_kode_verifikasi');
            $table->unsignedBigInteger('id_pengguna');
            $table->enum('tujuan', ['verifikasi_email', 'reset_kata_sandi']);
            $table->string('kode_hash', 255);
            $table->dateTime('berlaku_sampai');
            $table->unsignedTinyInteger('percobaan')->default(0);
            $table->dateTime('dikirim_pada');
            $table->dateTime('dikonsumsi_pada')->nullable();
            $table->dateTime('dibatalkan_pada')->nullable();
            $table->string('alamat_ip', 45)->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['id_pengguna', 'tujuan', 'dikonsumsi_pada']);
            $table->foreign('id_pengguna')->references('id_pengguna')->on('pengguna')->cascadeOnDelete();
        });

        Schema::create('token_reset_kata_sandi', function (Blueprint $table) {
            $table->id('id_token_reset_kata_sandi');
            $table->unsignedBigInteger('id_pengguna');
            $table->string('token_hash', 255);
            $table->dateTime('berlaku_sampai');
            $table->dateTime('digunakan_pada')->nullable();
            $table->dateTime('dibatalkan_pada')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index('token_hash');
            $table->foreign('id_pengguna')->references('id_pengguna')->on('pengguna')->cascadeOnDelete();
        });

        Schema::create('undangan_pengguna', function (Blueprint $table) {
            $table->id('id_undangan_pengguna');
            $table->unsignedBigInteger('id_orang');
            $table->string('email', 190);
            $table->unsignedBigInteger('id_role')->nullable();
            $table->string('token_hash', 255);
            $table->dateTime('berlaku_sampai');
            $table->dateTime('dipakai_pada')->nullable();
            $table->dateTime('dibatalkan_pada')->nullable();
            $table->unsignedBigInteger('id_pengguna_pengundang')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index('token_hash');
            $table->foreign('id_orang')->references('id_orang')->on('orang')->restrictOnDelete();
            $table->foreign('id_role')->references('id_role')->on('role')->restrictOnDelete();
            $table->foreign('id_pengguna_pengundang')->references('id_pengguna')->on('pengguna')->nullOnDelete();
        });

        Schema::create('kecocokan_orang', function (Blueprint $table) {
            $table->id('id_kecocokan_orang');
            $table->unsignedBigInteger('id_orang_baru');
            $table->unsignedBigInteger('id_orang_kandidat');
            $table->string('alasan', 100);
            $table->enum('status', ['menunggu', 'ditautkan', 'dibiarkan'])->default('menunggu');
            $table->unsignedBigInteger('id_pengguna_peninjau')->nullable();
            $table->dateTime('ditinjau_pada')->nullable();
            $table->string('catatan', 255)->nullable();
            $table->timestamps();

            $table->unique(['id_orang_baru', 'id_orang_kandidat']);
            $table->foreign('id_orang_baru')->references('id_orang')->on('orang')->restrictOnDelete();
            $table->foreign('id_orang_kandidat')->references('id_orang')->on('orang')->restrictOnDelete();
            $table->foreign('id_pengguna_peninjau')->references('id_pengguna')->on('pengguna')->nullOnDelete();
        });

        Schema::create('notifikasi', function (Blueprint $table) {
            $table->id('id_notifikasi');
            $table->unsignedBigInteger('id_pengguna');
            $table->string('jenis', 60);
            $table->string('judul', 150);
            $table->string('isi', 500)->nullable();
            $table->string('tautan', 255)->nullable();
            $table->text('payload')->nullable();
            $table->dateTime('dibaca_pada')->nullable();
            $table->timestamps();

            $table->index(['id_pengguna', 'dibaca_pada']);
            $table->foreign('id_pengguna')->references('id_pengguna')->on('pengguna')->cascadeOnDelete();
        });

        Schema::create('riwayat_pengiriman_email', function (Blueprint $table) {
            $table->id('id_riwayat_pengiriman_email');
            $table->string('penerima', 190);
            $table->string('jenis_pesan', 60);
            $table->enum('status', ['antre', 'terkirim', 'gagal']);
            $table->string('id_pesan_provider', 100)->nullable();
            $table->unsignedTinyInteger('percobaan')->default(0);
            $table->string('kode_error', 100)->nullable();
            $table->string('kunci_idempotensi', 64)->nullable()->unique();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_pengiriman_email');
        Schema::dropIfExists('notifikasi');
        Schema::dropIfExists('kecocokan_orang');
        Schema::dropIfExists('undangan_pengguna');
        Schema::dropIfExists('token_reset_kata_sandi');
        Schema::dropIfExists('kode_verifikasi');
    }
};
