<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kartu Keluarga dan akta kelahiran yang diunggah setelah PPDB atau untuk murid lama (Task 12.14). Berkas privat.
     */
    public function up(): void
    {
        Schema::create('dokumen_murid', function (Blueprint $table) {
            $table->id();
            $table->foreignId('murid_id')->constrained('murid')->restrictOnDelete();
            $table->string('jenis', 20);
            $table->string('berkas');
            $table->string('nama_berkas_asli');
            $table->unsignedInteger('ukuran');
            $table->foreignId('diunggah_oleh_id')->constrained('akun')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['murid_id', 'jenis']);
        });
    }

    /**
     * Menghapus tabel dokumen murid.
     */
    public function down(): void
    {
        Schema::dropIfExists('dokumen_murid');
    }
};
