<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Modul PPDB (db PPDB; spec 4.1): periode, jenis dokumen, dokumen wajib per periode, pendaftaran beserta dokumen dan
 * riwayatnya, serta rujukan asing `tagihan.pendaftaran_id` yang ditunda migrasi tagihan.
 */
return new class extends Migration
{
    /**
     * Membuat tabel periode_ppdb, jenis_dokumen, periode_dokumen, pendaftaran, dokumen_pendaftaran, dan riwayat_pendaftaran.
     */
    public function up(): void
    {
        Schema::create('periode_ppdb', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahun_ajaran_id')->unique()->constrained('tahun_ajaran')->restrictOnDelete();
            $table->string('status', 10)->default('draf');
            $table->date('tanggal_buka')->nullable();
            $table->date('tanggal_tutup')->nullable();
            $table->unsignedSmallInteger('kuota');
            $table->date('jatuh_tempo_uang_pangkal');
            $table->timestamps();
        });

        Schema::create('jenis_dokumen', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->string('nama', 100)->unique();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('periode_dokumen', function (Blueprint $table) {
            $table->foreignId('periode_ppdb_id')->constrained('periode_ppdb')->restrictOnDelete();
            $table->foreignId('jenis_dokumen_id')->constrained('jenis_dokumen')->restrictOnDelete();

            $table->primary(['periode_ppdb_id', 'jenis_dokumen_id']);
        });

        Schema::create('pendaftaran', function (Blueprint $table) {
            $table->id();
            $table->string('nomor', 10)->nullable()->unique();
            $table->foreignId('periode_ppdb_id')->constrained('periode_ppdb')->restrictOnDelete();
            $table->foreignId('akun_id')->constrained('akun')->restrictOnDelete();
            $table->foreignId('diisi_oleh_id')->constrained('akun')->restrictOnDelete();
            $table->string('jenis', 10);
            $table->foreignId('tingkat_id')->constrained('tingkat')->restrictOnDelete();
            $table->string('status', 20)->default('draf');
            $table->string('nama_lengkap', 100);
            $table->char('nik', 16)->nullable();
            $table->char('jenis_kelamin', 1)->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->json('data_formulir')->nullable();
            $table->dateTime('dikirim_pada')->nullable();
            $table->foreignId('murid_id')->nullable()->constrained('murid')->restrictOnDelete();
            $table->dateTime('dikecualikan_pada')->nullable();
            $table->foreignId('dikecualikan_oleh_id')->nullable()->constrained('akun')->restrictOnDelete();
            $table->string('alasan_pengecualian', 255)->nullable();
            $table->unsignedTinyInteger('persen_potongan')->nullable();
            $table->bigInteger('nominal_potongan')->nullable();
            $table->timestamps();

            $table->index(['periode_ppdb_id', 'status']);
            $table->index(['periode_ppdb_id', 'nik']);
        });

        Schema::create('dokumen_pendaftaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pendaftaran_id')->constrained('pendaftaran')->restrictOnDelete();
            $table->foreignId('jenis_dokumen_id')->constrained('jenis_dokumen')->restrictOnDelete();
            $table->string('berkas', 255);
            $table->string('nama_berkas_asli', 255);
            $table->unsignedInteger('ukuran');
            $table->string('status', 10)->default('menunggu');
            $table->string('catatan', 255)->nullable();
            $table->foreignId('diperiksa_oleh_id')->nullable()->constrained('akun')->restrictOnDelete();
            $table->dateTime('diperiksa_pada')->nullable();
            $table->timestamps();

            $table->unique(['pendaftaran_id', 'jenis_dokumen_id']);
        });

        Schema::create('riwayat_pendaftaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pendaftaran_id')->constrained('pendaftaran')->restrictOnDelete();
            $table->string('status_lama', 20)->nullable();
            $table->string('status_baru', 20);
            $table->text('catatan')->nullable();
            $table->foreignId('oleh_id')->nullable()->constrained('akun')->restrictOnDelete();
            $table->timestamp('created_at')->nullable();
        });

        Schema::table('tagihan', function (Blueprint $table) {
            $table->foreign('pendaftaran_id')->references('id')->on('pendaftaran')->restrictOnDelete();
        });

        DB::statement('ALTER TABLE periode_ppdb ADD CONSTRAINT periode_ppdb_kuota_check CHECK (kuota > 0)');
        DB::statement('ALTER TABLE pendaftaran ADD CONSTRAINT pendaftaran_potongan_check CHECK (nominal_potongan IS NULL OR nominal_potongan >= 0)');
    }

    /**
     * Menghapus tabel PPDB beserta rujukan asing dari tagihan.
     */
    public function down(): void
    {
        Schema::table('tagihan', function (Blueprint $table) {
            $table->dropForeign(['pendaftaran_id']);
        });

        Schema::dropIfExists('riwayat_pendaftaran');
        Schema::dropIfExists('dokumen_pendaftaran');
        Schema::dropIfExists('pendaftaran');
        Schema::dropIfExists('periode_dokumen');
        Schema::dropIfExists('jenis_dokumen');
        Schema::dropIfExists('periode_ppdb');
    }
};
