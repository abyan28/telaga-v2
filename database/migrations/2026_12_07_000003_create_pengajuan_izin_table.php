<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pengajuan izin dan sakit dari wali (alur 8, db pengajuan_izin), beserta kunci asing dari `absensi_murid`.
 */
return new class extends Migration
{
    /**
     * Membuat tabel `pengajuan_izin` dan menautkan `absensi_murid.pengajuan_izin_id`.
     */
    public function up(): void
    {
        Schema::create('pengajuan_izin', function (Blueprint $table) {
            $table->id();
            $table->foreignId('murid_id')->constrained('murid')->restrictOnDelete();
            $table->foreignId('akun_id')->constrained('akun')->restrictOnDelete();
            $table->foreignId('kelas_id')->constrained('kelas')->restrictOnDelete();
            $table->string('jenis', 5);
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->string('keterangan', 255);
            $table->string('lampiran', 255)->nullable();
            $table->string('status', 10)->default('diajukan');
            $table->foreignId('diproses_oleh_id')->nullable()->constrained('akun')->restrictOnDelete();
            $table->dateTime('diproses_pada')->nullable();
            $table->string('alasan_tolak', 255)->nullable();
            $table->dateTime('dibatalkan_pada')->nullable();
            $table->timestamps();

            $table->index(['kelas_id', 'status']);
            $table->index(['murid_id', 'tanggal_mulai']);
        });

        Schema::table('absensi_murid', function (Blueprint $table) {
            $table->foreign('pengajuan_izin_id')->references('id')->on('pengajuan_izin')->restrictOnDelete();
        });
    }

    /**
     * Melepas kunci asing dan menghapus tabel.
     */
    public function down(): void
    {
        Schema::table('absensi_murid', function (Blueprint $table) {
            $table->dropForeign(['pengajuan_izin_id']);
        });
        Schema::dropIfExists('pengajuan_izin');
    }
};
