<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Absensi murid harian (alur 8, db absensi_kelas dan absensi_murid). `pengajuan_izin_id` belum berkunci asing:
 * tabel `pengajuan_izin` dibuat Task 6.3, yang menambahkan kuncinya.
 */
return new class extends Migration
{
    /**
     * Membuat tabel `absensi_kelas` dan `absensi_murid`.
     */
    public function up(): void
    {
        Schema::create('absensi_kelas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kelas_id')->constrained('kelas')->restrictOnDelete();
            $table->date('tanggal');
            $table->foreignId('disimpan_oleh_id')->constrained('akun')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['kelas_id', 'tanggal']);
        });

        Schema::create('absensi_murid', function (Blueprint $table) {
            $table->id();
            $table->foreignId('murid_id')->constrained('murid')->restrictOnDelete();
            $table->date('tanggal');
            $table->foreignId('kelas_id')->constrained('kelas')->restrictOnDelete();
            $table->string('status', 5);
            $table->string('keterangan', 255)->nullable();
            $table->unsignedBigInteger('pengajuan_izin_id')->nullable();
            $table->foreignId('diubah_oleh_id')->constrained('akun')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['murid_id', 'tanggal']);
            $table->index(['kelas_id', 'tanggal']);
            $table->index('pengajuan_izin_id');
        });
    }

    /**
     * Menghapus kedua tabel.
     */
    public function down(): void
    {
        Schema::dropIfExists('absensi_murid');
        Schema::dropIfExists('absensi_kelas');
    }
};
