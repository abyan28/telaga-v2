<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Membuat tabel rencana_kenaikan (docs/database.md): hasil alat kenaikan kelas, satu baris per murid per
     * tahun ajaran tujuan, diterapkan saat tahun tujuan diaktifkan. Relasi RESTRICT.
     */
    public function up(): void
    {
        Schema::create('rencana_kenaikan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('murid_id')->constrained('murid')->restrictOnDelete();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajaran')->restrictOnDelete();
            $table->string('hasil', 15);
            $table->foreignId('kelas_tujuan_id')->nullable()->constrained('kelas')->restrictOnDelete();
            $table->dateTime('diterapkan_pada')->nullable();
            $table->timestamps();

            $table->unique(['murid_id', 'tahun_ajaran_id']);
        });
    }

    /**
     * Menghapus tabel rencana_kenaikan.
     */
    public function down(): void
    {
        Schema::dropIfExists('rencana_kenaikan');
    }
};
