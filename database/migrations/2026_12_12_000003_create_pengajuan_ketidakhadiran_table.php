<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pengajuan ketidakhadiran pegawai (alur 10, db pengajuan_ketidakhadiran) dan rujukannya di absensi pegawai.
 */
return new class extends Migration
{
    /**
     * Membuat tabel dan kolom rujukan.
     */
    public function up(): void
    {
        Schema::create('pengajuan_ketidakhadiran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('akun_id')->constrained('akun')->restrictOnDelete();
            $table->foreignId('jenis_ketidakhadiran_id')->constrained('jenis_ketidakhadiran')->restrictOnDelete();
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->string('keterangan');
            $table->string('lampiran')->nullable();
            $table->string('status', 10)->default('diajukan');
            $table->foreignId('diproses_oleh_id')->nullable()->constrained('akun')->restrictOnDelete();
            $table->dateTime('diproses_pada')->nullable();
            $table->string('alasan_tolak')->nullable();
            $table->dateTime('dibatalkan_pada')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['akun_id', 'tanggal_mulai']);
        });

        Schema::table('absensi_pegawai', function (Blueprint $table) {
            $table->foreignId('pengajuan_ketidakhadiran_id')->nullable()->after('jenis_ketidakhadiran_id')->constrained('pengajuan_ketidakhadiran')->restrictOnDelete();
        });
    }

    /**
     * Menghapus kolom rujukan dan tabel.
     */
    public function down(): void
    {
        Schema::table('absensi_pegawai', fn (Blueprint $table) => $table->dropConstrainedForeignId('pengajuan_ketidakhadiran_id'));
        Schema::dropIfExists('pengajuan_ketidakhadiran');
    }
};
