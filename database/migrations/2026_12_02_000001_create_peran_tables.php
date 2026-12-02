<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Membuat tabel peran, akun_peran, dan peran_izin (docs/database.md).
     * Daftar izin tidak punya tabel, karena ditulis di kode (enum Izin).
     */
    public function up(): void
    {
        Schema::create('peran', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->nullable()->unique();
            $table->string('nama', 50)->unique();
            $table->boolean('dikunci')->default(false);
            $table->timestamps();
        });

        Schema::create('akun_peran', function (Blueprint $table) {
            $table->foreignId('akun_id')->constrained('akun')->restrictOnDelete();
            $table->foreignId('peran_id')->constrained('peran')->restrictOnDelete();
            $table->primary(['akun_id', 'peran_id']);
        });

        Schema::create('peran_izin', function (Blueprint $table) {
            $table->foreignId('peran_id')->constrained('peran')->cascadeOnDelete();
            $table->string('izin', 100);
            $table->primary(['peran_id', 'izin']);
        });
    }

    /**
     * Menghapus tabel yang dibuat di atas.
     */
    public function down(): void
    {
        Schema::dropIfExists('peran_izin');
        Schema::dropIfExists('akun_peran');
        Schema::dropIfExists('peran');
    }
};
