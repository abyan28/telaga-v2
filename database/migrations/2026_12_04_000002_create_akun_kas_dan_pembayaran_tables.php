<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Membuat tabel akun_kas, pembayaran, pembayaran_tagihan, dan pengembalian (docs/database.md, Tagihan dan
     * pembayaran, serta akun_kas di Kas dan tabungan). Akun kas dibuat di sini karena pembayaran merujuknya
     * (spec 3.3). Halaman kelolanya dibuat Task 3.5.
     */
    public function up(): void
    {
        Schema::create('akun_kas', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100)->unique();
            $table->string('jenis', 5);
            $table->string('nama_bank', 50)->nullable();
            $table->string('nomor_rekening', 30)->nullable();
            $table->string('atas_nama', 100)->nullable();
            $table->boolean('tampil_ke_wali')->default(false);
            $table->bigInteger('saldo_awal')->default(0);
            $table->date('tanggal_saldo_awal');
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('pembayaran', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_kuitansi', 20)->nullable()->unique();
            $table->string('cara', 20);
            $table->string('metode', 10);
            $table->bigInteger('jumlah');
            $table->date('tanggal_bayar')->index();
            $table->string('bank_asal', 50)->nullable();
            $table->string('bukti', 255)->nullable();
            $table->foreignId('akun_kas_id')->nullable()->constrained('akun_kas')->restrictOnDelete();
            $table->foreignId('akun_id')->nullable()->index()->constrained('akun')->restrictOnDelete();
            $table->foreignId('dicatat_oleh_id')->constrained('akun')->restrictOnDelete();
            $table->string('status', 20);
            $table->foreignId('diverifikasi_oleh_id')->nullable()->constrained('akun')->restrictOnDelete();
            $table->dateTime('sah_pada')->nullable();
            $table->string('alasan_tolak', 255)->nullable();
            $table->string('keterangan', 255)->nullable();
            $table->string('alasan_batal', 255)->nullable();
            $table->foreignId('dibatalkan_oleh_id')->nullable()->constrained('akun')->restrictOnDelete();
            $table->dateTime('dibatalkan_pada')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });

        Schema::create('pembayaran_tagihan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pembayaran_id')->constrained('pembayaran')->restrictOnDelete();
            $table->foreignId('tagihan_id')->index()->constrained('tagihan')->restrictOnDelete();
            $table->bigInteger('jumlah');
            $table->timestamps();

            $table->unique(['pembayaran_id', 'tagihan_id']);
        });

        Schema::create('pengembalian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tagihan_id')->constrained('tagihan')->restrictOnDelete();
            $table->bigInteger('jumlah');
            $table->date('tanggal');
            $table->foreignId('akun_kas_id')->constrained('akun_kas')->restrictOnDelete();
            $table->string('penerima', 100);
            $table->string('alasan', 255);
            $table->string('status', 10);
            $table->foreignId('dicatat_oleh_id')->constrained('akun')->restrictOnDelete();
            $table->string('alasan_batal', 255)->nullable();
            $table->foreignId('dibatalkan_oleh_id')->nullable()->constrained('akun')->restrictOnDelete();
            $table->dateTime('dibatalkan_pada')->nullable();
            $table->timestamps();
        });

        DB::statement('ALTER TABLE akun_kas ADD CONSTRAINT akun_kas_saldo_awal_check CHECK (saldo_awal >= 0)');
        DB::statement('ALTER TABLE pembayaran ADD CONSTRAINT pembayaran_jumlah_check CHECK (jumlah > 0)');
        DB::statement("ALTER TABLE pembayaran ADD CONSTRAINT pembayaran_akun_kas_check CHECK ((akun_kas_id IS NULL) = (cara = 'saldo_awal'))");
        DB::statement('ALTER TABLE pembayaran_tagihan ADD CONSTRAINT pembayaran_tagihan_jumlah_check CHECK (jumlah > 0)');
        DB::statement('ALTER TABLE pengembalian ADD CONSTRAINT pengembalian_jumlah_check CHECK (jumlah > 0)');
    }

    /**
     * Menghapus tabel pengembalian, pembayaran_tagihan, pembayaran, dan akun_kas.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengembalian');
        Schema::dropIfExists('pembayaran_tagihan');
        Schema::dropIfExists('pembayaran');
        Schema::dropIfExists('akun_kas');
    }
};
