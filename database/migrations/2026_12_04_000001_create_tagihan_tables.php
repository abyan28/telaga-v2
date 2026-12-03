<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Membuat tabel jenis_tagihan, penagihan, dan tagihan (docs/database.md, Tagihan dan pembayaran).
     * Rujukan asing `tagihan.pendaftaran_id` ditambah migrasi PPDB, karena tabel `pendaftaran` belum ada.
     */
    public function up(): void
    {
        Schema::create('jenis_tagihan', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->nullable()->unique();
            $table->string('nama', 100)->unique();
            $table->string('sifat', 10);
            $table->bigInteger('nominal_bawaan')->nullable();
            $table->boolean('boleh_dicicil');
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('penagihan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jenis_tagihan_id')->constrained('jenis_tagihan')->restrictOnDelete();
            $table->string('nama', 150);
            $table->bigInteger('nominal');
            $table->date('jatuh_tempo');
            $table->json('sasaran');
            $table->foreignId('dibuat_oleh_id')->nullable()->constrained('akun')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('tagihan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('murid_id')->constrained('murid')->restrictOnDelete();
            $table->foreignId('jenis_tagihan_id')->constrained('jenis_tagihan')->restrictOnDelete();
            $table->foreignId('penagihan_id')->nullable()->constrained('penagihan')->restrictOnDelete();
            $table->unsignedBigInteger('pendaftaran_id')->nullable()->index();
            $table->string('nama', 150);
            $table->date('bulan')->nullable();
            $table->bigInteger('nominal');
            $table->bigInteger('terbayar')->default(0);
            $table->date('jatuh_tempo');
            $table->string('status', 15)->default('belum_dibayar');
            $table->boolean('saldo_awal')->default(false);
            $table->string('keterangan', 255)->nullable();
            $table->foreignId('dibuat_oleh_id')->nullable()->constrained('akun')->restrictOnDelete();
            $table->string('alasan_batal', 255)->nullable();
            $table->foreignId('dibatalkan_oleh_id')->nullable()->constrained('akun')->restrictOnDelete();
            $table->dateTime('dibatalkan_pada')->nullable();
            $table->timestamps();

            $table->unique(['murid_id', 'jenis_tagihan_id', 'bulan']);
            $table->index(['murid_id', 'status']);
            $table->index(['status', 'jatuh_tempo']);
        });

        DB::statement('ALTER TABLE jenis_tagihan ADD CONSTRAINT jenis_tagihan_nominal_check CHECK (nominal_bawaan IS NULL OR nominal_bawaan > 0)');
        DB::statement('ALTER TABLE penagihan ADD CONSTRAINT penagihan_nominal_check CHECK (nominal > 0)');
        DB::statement('ALTER TABLE tagihan ADD CONSTRAINT tagihan_nominal_check CHECK (nominal > 0)');
        DB::statement('ALTER TABLE tagihan ADD CONSTRAINT tagihan_terbayar_check CHECK (terbayar >= 0 AND terbayar <= nominal)');
    }

    /**
     * Menghapus tabel tagihan, penagihan, dan jenis_tagihan.
     */
    public function down(): void
    {
        Schema::dropIfExists('tagihan');
        Schema::dropIfExists('penagihan');
        Schema::dropIfExists('jenis_tagihan');
    }
};
