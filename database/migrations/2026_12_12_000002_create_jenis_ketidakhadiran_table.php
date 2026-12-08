<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jenis ketidakhadiran pegawai (alur 10, db jenis_ketidakhadiran) dan rujukannya di absensi pegawai.
 * Isi bawaannya dipasang JenisKetidakhadiranBawaanSeeder.
 */
return new class extends Migration
{
    /**
     * Membuat tabel dan kolom rujukan.
     */
    public function up(): void
    {
        Schema::create('jenis_ketidakhadiran', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 50)->unique();
            $table->unsignedTinyInteger('batas_hari_tanpa_bukti')->nullable();
            $table->unsignedTinyInteger('urutan');
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::table('absensi_pegawai', function (Blueprint $table) {
            $table->foreignId('jenis_ketidakhadiran_id')->nullable()->after('jam_pulang_resmi')->constrained('jenis_ketidakhadiran')->restrictOnDelete();
        });
    }

    /**
     * Menghapus kolom rujukan dan tabel.
     */
    public function down(): void
    {
        Schema::table('absensi_pegawai', fn (Blueprint $table) => $table->dropConstrainedForeignId('jenis_ketidakhadiran_id'));
        Schema::dropIfExists('jenis_ketidakhadiran');
    }
};
