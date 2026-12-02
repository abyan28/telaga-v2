<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Membuat tabel tahun_ajaran, semester, tingkat, kelas, dan penugasan_guru (docs/database.md).
     * Aturan yang melibatkan beberapa baris (satu tahun Aktif, satu wali kelas per tanggal) dijaga aplikasi.
     */
    public function up(): void
    {
        Schema::create('tahun_ajaran', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 9)->unique();
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->string('status', 10)->default('disiapkan');
            $table->timestamps();
        });

        Schema::create('semester', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajaran')->restrictOnDelete();
            $table->string('jenis', 6);
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->date('tanggal_akhir_hitung')->nullable();
            $table->date('tanggal_pembagian_rapor')->nullable();
            $table->timestamps();

            $table->unique(['tahun_ajaran_id', 'jenis']);
        });

        Schema::create('tingkat', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 5)->unique();
            $table->string('nama', 50);
            $table->unsignedTinyInteger('urutan')->unique();
            $table->timestamps();
        });

        Schema::create('kelas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajaran')->restrictOnDelete();
            $table->foreignId('tingkat_id')->constrained('tingkat')->restrictOnDelete();
            $table->string('nama', 50);
            $table->timestamps();

            $table->unique(['tahun_ajaran_id', 'nama']);
        });

        Schema::create('penugasan_guru', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kelas_id')->constrained('kelas')->restrictOnDelete();
            $table->foreignId('akun_id')->constrained('akun')->restrictOnDelete();
            $table->string('jenis', 20);
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai')->nullable();
            $table->timestamps();

            $table->index('akun_id');
            $table->index(['kelas_id', 'jenis']);
        });

        // Pengaman terakhir di database: tanggal selesai tidak boleh sebelum tanggal mulai.
        DB::statement('ALTER TABLE tahun_ajaran ADD CONSTRAINT tahun_ajaran_tanggal_check CHECK (tanggal_selesai > tanggal_mulai)');
        DB::statement('ALTER TABLE semester ADD CONSTRAINT semester_tanggal_check CHECK (tanggal_selesai > tanggal_mulai)');
        DB::statement('ALTER TABLE penugasan_guru ADD CONSTRAINT penugasan_guru_tanggal_check CHECK (tanggal_selesai IS NULL OR tanggal_selesai >= tanggal_mulai)');
    }

    /**
     * Menghapus semua tabel yang dibuat di atas.
     */
    public function down(): void
    {
        Schema::dropIfExists('penugasan_guru');
        Schema::dropIfExists('kelas');
        Schema::dropIfExists('tingkat');
        Schema::dropIfExists('semester');
        Schema::dropIfExists('tahun_ajaran');
    }
};
