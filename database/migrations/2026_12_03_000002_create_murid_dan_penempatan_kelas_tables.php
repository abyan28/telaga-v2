<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Membuat tabel murid dan penempatan_kelas (docs/database.md). Kolom yang wajib hanya nama, jenis kelamin,
     * dan status, karena data murid lama hasil impor bisa tidak lengkap. Tabel wali_murid dan rencana_kenaikan
     * dibuat task masing-masing (2.4 dan 2.6).
     */
    public function up(): void
    {
        Schema::create('murid', function (Blueprint $table) {
            $table->id();

            // Identitas
            $table->string('nis', 20)->nullable()->unique();
            $table->string('nisn', 10)->nullable()->unique();
            $table->char('nik', 16)->nullable()->unique();
            $table->char('no_kk', 16)->nullable();
            $table->string('nama_lengkap', 100)->index();
            $table->string('nama_panggilan', 50)->nullable();
            $table->char('jenis_kelamin', 1);
            $table->string('agama', 20)->nullable();
            $table->string('tempat_lahir', 100)->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->unsignedTinyInteger('anak_ke')->nullable();
            $table->unsignedTinyInteger('jumlah_saudara')->nullable();
            $table->string('kewarganegaraan', 50)->nullable();
            $table->string('bahasa_sehari_hari', 100)->nullable();
            $table->string('riwayat_penyakit', 255)->nullable();
            $table->string('foto', 255)->nullable();

            // Alamat anak
            $table->string('alamat_jalan', 255)->nullable();
            $table->string('alamat_rt', 3)->nullable();
            $table->string('alamat_rw', 3)->nullable();
            $table->string('kode_wilayah', 13)->nullable();
            $table->char('kode_pos', 5)->nullable();

            // Orang tua: ayah dan ibu memakai kolom yang sama dengan awalan berbeda
            foreach (['ayah', 'ibu'] as $orangTua) {
                $table->string("{$orangTua}_status", 20)->nullable();
                $table->string("{$orangTua}_nama", 100)->nullable();
                $table->char("{$orangTua}_nik", 16)->nullable();
                $table->string("{$orangTua}_tempat_lahir", 100)->nullable();
                $table->date("{$orangTua}_tanggal_lahir")->nullable();
                $table->string("{$orangTua}_agama", 20)->nullable();
                $table->string("{$orangTua}_pendidikan", 20)->nullable();
                $table->string("{$orangTua}_pekerjaan", 30)->nullable();
                $table->string("{$orangTua}_pekerjaan_lainnya", 100)->nullable();
                $table->string("{$orangTua}_penghasilan", 20)->nullable();
                $table->string("{$orangTua}_alamat", 255)->nullable();
                $table->string("{$orangTua}_no_hp", 20)->nullable();
            }

            // Keterangan lain
            $table->boolean('sudah_mengaji')->nullable();
            $table->string('tempat_mengaji', 100)->nullable();
            $table->string('metode_mengaji', 100)->nullable();
            $table->string('jilid_mengaji', 20)->nullable();
            $table->string('riwayat_belajar', 10)->nullable();
            $table->string('tempat_belajar', 100)->nullable();
            $table->string('ukuran_baju', 10)->nullable();

            // Status
            $table->string('status', 10)->default('calon');
            $table->date('tanggal_aktif')->nullable();
            $table->date('tanggal_keluar')->nullable();
            $table->string('sekolah_tujuan', 150)->nullable();
            $table->text('keterangan_keluar')->nullable();
            $table->timestamps();

            $table->foreign('kode_wilayah')->references('kode')->on('wilayah')->restrictOnDelete();
        });

        Schema::create('penempatan_kelas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('murid_id')->constrained('murid')->restrictOnDelete();
            $table->foreignId('kelas_id')->constrained('kelas')->restrictOnDelete();
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai')->nullable();
            $table->timestamps();

            $table->index(['murid_id', 'tanggal_mulai']);
        });

        // Pengaman terakhir di database: hari terakhir di kelas tidak boleh sebelum tanggal mulai.
        DB::statement('ALTER TABLE penempatan_kelas ADD CONSTRAINT penempatan_kelas_tanggal_check CHECK (tanggal_selesai IS NULL OR tanggal_selesai >= tanggal_mulai)');
    }

    /**
     * Menghapus kedua tabel yang dibuat di atas.
     */
    public function down(): void
    {
        Schema::dropIfExists('penempatan_kelas');
        Schema::dropIfExists('murid');
    }
};
