<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Membuat tabel kategori_kas, transaksi_kas, dan tutup_buku (docs/database.md, Kas dan tabungan; spec 3.5).
     * `setoran_tabungan_id` dan `mutasi_tabungan_id` dibuat tanpa rujukan asing; rujukannya ditambah Task 3.7
     * bersama tabel tabungan.
     */
    public function up(): void
    {
        Schema::create('kategori_kas', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->string('arah', 6);
            $table->foreignId('jenis_tagihan_id')->nullable()->unique()->constrained('jenis_tagihan')->restrictOnDelete();
            $table->string('kode', 30)->nullable()->unique();
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->unique(['nama', 'arah']);
        });

        Schema::create('transaksi_kas', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal')->index();
            $table->foreignId('akun_kas_id')->constrained('akun_kas')->restrictOnDelete();
            $table->string('jenis', 15);
            $table->foreignId('akun_kas_tujuan_id')->nullable()->constrained('akun_kas')->restrictOnDelete();
            $table->foreignId('kategori_kas_id')->nullable()->constrained('kategori_kas')->restrictOnDelete();
            $table->bigInteger('nominal');
            $table->string('keterangan', 255)->nullable();
            $table->string('nota', 255)->nullable();
            $table->foreignId('pembayaran_id')->nullable()->index()->constrained('pembayaran')->restrictOnDelete();
            $table->foreignId('pengembalian_id')->nullable()->index()->constrained('pengembalian')->restrictOnDelete();
            $table->unsignedBigInteger('setoran_tabungan_id')->nullable()->index();
            $table->unsignedBigInteger('mutasi_tabungan_id')->nullable()->index();
            $table->foreignId('membatalkan_id')->nullable()->unique()->constrained('transaksi_kas')->restrictOnDelete();
            $table->foreignId('dicatat_oleh_id')->constrained('akun')->restrictOnDelete();
            $table->timestamp('created_at')->nullable();

            $table->index(['akun_kas_id', 'tanggal']);
            $table->index(['akun_kas_tujuan_id', 'tanggal']);
        });

        Schema::create('tutup_buku', function (Blueprint $table) {
            $table->id();
            $table->date('bulan')->unique();
            $table->foreignId('ditutup_oleh_id')->constrained('akun')->restrictOnDelete();
            $table->dateTime('ditutup_pada');
            $table->timestamps();
        });

        DB::statement('ALTER TABLE transaksi_kas ADD CONSTRAINT transaksi_kas_nominal_check CHECK (nominal > 0)');
        DB::statement('ALTER TABLE transaksi_kas ADD CONSTRAINT transaksi_kas_tujuan_check CHECK (akun_kas_tujuan_id IS NULL OR akun_kas_tujuan_id <> akun_kas_id)');
    }

    /**
     * Menghapus tabel tutup_buku, transaksi_kas, dan kategori_kas.
     */
    public function down(): void
    {
        Schema::dropIfExists('tutup_buku');
        Schema::dropIfExists('transaksi_kas');
        Schema::dropIfExists('kategori_kas');
    }
};
