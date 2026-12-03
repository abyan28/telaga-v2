<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Membuat tabel wilayah (docs/database.md): data acuan Kepmendagri untuk pilihan alamat bertingkat.
     * Tanpa foreign key dan tanpa kolom waktu, karena isinya dimuat dari berkas data dan kode lama
     * yang sudah tidak ada hanya ditandai tidak aktif.
     */
    public function up(): void
    {
        Schema::create('wilayah', function (Blueprint $table) {
            $table->string('kode', 13)->primary();
            $table->string('kode_induk', 13)->nullable()->index();
            $table->string('nama', 100);
            $table->string('tingkat', 10);
            $table->char('kode_pos', 5)->nullable();
            $table->boolean('aktif')->default(true);

            $table->index(['tingkat', 'nama']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wilayah');
    }
};
