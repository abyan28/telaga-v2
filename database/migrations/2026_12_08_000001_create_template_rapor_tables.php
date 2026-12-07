<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Template rapor per tahun ajaran (alur 9, Butir capaian dan daftar isian; db bagian_capaian, butir_capaian, daftar_rapor).
 * Butir yang sudah dinilai tidak dihapus tetapi dinonaktifkan, sehingga relasinya memakai RESTRICT.
 */
return new class extends Migration
{
    /**
     * Membuat tabel `bagian_capaian`, `butir_capaian`, dan `daftar_rapor`.
     */
    public function up(): void
    {
        Schema::create('bagian_capaian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajaran')->restrictOnDelete();
            $table->char('kode', 1);
            $table->string('nama', 150);
            $table->text('kalimat_capaian_umum');
            $table->unsignedTinyInteger('urutan');
            $table->timestamps();

            $table->unique(['tahun_ajaran_id', 'kode']);
        });

        Schema::create('butir_capaian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bagian_capaian_id')->constrained('bagian_capaian')->restrictOnDelete();
            $table->text('teks');
            $table->unsignedSmallInteger('urutan');
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->index(['bagian_capaian_id', 'urutan']);
        });

        Schema::create('daftar_rapor', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajaran')->restrictOnDelete();
            $table->string('jenis', 20);
            $table->string('nama', 100);
            $table->unsignedTinyInteger('urutan');
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->unique(['tahun_ajaran_id', 'jenis', 'nama']);
        });
    }

    /**
     * Menghapus ketiga tabel.
     */
    public function down(): void
    {
        Schema::dropIfExists('daftar_rapor');
        Schema::dropIfExists('butir_capaian');
        Schema::dropIfExists('bagian_capaian');
    }
};
