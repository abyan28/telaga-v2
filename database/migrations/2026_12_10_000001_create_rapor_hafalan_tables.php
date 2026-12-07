<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rapor hafalan (alur 9, Rapor hafalan; db bagian_hafalan, butir_hafalan, rapor_hafalan_nilai). Rapor hafalan memakai
 * tabel `rapor` yang sama dengan rapor utama, dibedakan kolom `jenis`, karena alur status, revisi, dan pembagiannya
 * sama. Guru Qiraati ditandai di penugasan guru pendamping.
 */
return new class extends Migration
{
    /**
     * Membuat tabel butir hafalan dan menambah kolom rapor serta penugasan.
     */
    public function up(): void
    {
        Schema::create('bagian_hafalan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajaran')->restrictOnDelete();
            $table->foreignId('tingkat_id')->constrained('tingkat')->restrictOnDelete();
            $table->string('kode', 2);
            $table->string('nama', 100);
            $table->unsignedSmallInteger('urutan');
            $table->timestamps();

            $table->index(['tahun_ajaran_id', 'tingkat_id']);
        });

        Schema::create('butir_hafalan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bagian_hafalan_id')->constrained('bagian_hafalan')->restrictOnDelete();
            $table->string('teks', 255);
            $table->unsignedSmallInteger('urutan');
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        // Indeks unik baru dibuat lebih dulu agar rujukan `murid_id` tetap punya indeks saat yang lama dilepas.
        Schema::table('rapor', function (Blueprint $table) {
            $table->string('jenis', 10)->default('utama')->after('kelas_id');
            $table->string('qiraati', 100)->nullable()->after('refleksi_guru');
            $table->text('catatan_hafalan')->nullable()->after('qiraati');
            $table->unique(['murid_id', 'semester_id', 'jenis', 'versi']);
        });

        Schema::table('rapor', function (Blueprint $table) {
            $table->dropUnique(['murid_id', 'semester_id', 'versi']);
        });

        Schema::create('rapor_hafalan_nilai', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rapor_id')->constrained('rapor')->restrictOnDelete();
            $table->foreignId('butir_hafalan_id')->constrained('butir_hafalan')->restrictOnDelete();
            $table->string('tingkat', 3);
            $table->timestamps();

            $table->unique(['rapor_id', 'butir_hafalan_id']);
        });

        Schema::table('penugasan_guru', function (Blueprint $table) {
            $table->boolean('guru_qiraati')->default(false)->after('jenis');
        });
    }

    /**
     * Mengembalikan susunan semula.
     */
    public function down(): void
    {
        Schema::table('penugasan_guru', function (Blueprint $table) {
            $table->dropColumn('guru_qiraati');
        });
        Schema::dropIfExists('rapor_hafalan_nilai');
        Schema::table('rapor', function (Blueprint $table) {
            $table->unique(['murid_id', 'semester_id', 'versi']);
        });
        Schema::table('rapor', function (Blueprint $table) {
            $table->dropUnique(['murid_id', 'semester_id', 'jenis', 'versi']);
            $table->dropColumn(['jenis', 'qiraati', 'catatan_hafalan']);
        });
        Schema::dropIfExists('butir_hafalan');
        Schema::dropIfExists('bagian_hafalan');
    }
};
