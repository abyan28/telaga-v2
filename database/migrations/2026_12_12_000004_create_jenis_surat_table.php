<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jenis surat dan templatenya (alur 11, db jenis_surat).
 */
return new class extends Migration
{
    /**
     * Membuat tabel.
     */
    public function up(): void
    {
        Schema::create('jenis_surat', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100)->unique();
            $table->string('kode', 10)->unique();
            $table->string('sumber_data', 10);
            $table->mediumText('template');
            $table->string('ukuran_kertas', 5)->default('a4');
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Menghapus tabel.
     */
    public function down(): void
    {
        Schema::dropIfExists('jenis_surat');
    }
};
