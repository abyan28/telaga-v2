<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tabungan murid (db Kas dan tabungan; spec 3.7): rekening, setoran beserta rinciannya, dan buku besar tabungan, serta
 * rujukan asing baris titipan di `transaksi_kas`.
 */
return new class extends Migration
{
    /**
     * Membuat tabel tabungan, setoran_tabungan, setoran_tabungan_rincian, dan mutasi_tabungan.
     */
    public function up(): void
    {
        Schema::create('tabungan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('murid_id')->unique()->constrained('murid')->restrictOnDelete();
            $table->bigInteger('saldo')->default(0);
            $table->timestamps();
        });

        Schema::create('setoran_tabungan', function (Blueprint $table) {
            $table->id();
            $table->string('cara', 20);
            $table->foreignId('kelas_id')->nullable()->constrained('kelas')->restrictOnDelete();
            $table->date('tanggal');
            $table->string('status', 10);
            $table->foreignId('dicatat_oleh_id')->constrained('akun')->restrictOnDelete();
            $table->foreignId('akun_kas_id')->nullable()->constrained('akun_kas')->restrictOnDelete();
            $table->date('tanggal_diposting')->nullable();
            $table->foreignId('diposting_oleh_id')->nullable()->constrained('akun')->restrictOnDelete();
            $table->string('alasan_batal', 255)->nullable();
            $table->foreignId('dibatalkan_oleh_id')->nullable()->constrained('akun')->restrictOnDelete();
            $table->dateTime('dibatalkan_pada')->nullable();
            $table->timestamps();

            $table->index(['kelas_id', 'status']);
            $table->index(['status', 'tanggal']);
        });

        Schema::create('setoran_tabungan_rincian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('setoran_tabungan_id')->constrained('setoran_tabungan')->cascadeOnDelete();
            $table->foreignId('murid_id')->index()->constrained('murid')->restrictOnDelete();
            $table->bigInteger('nominal_dicatat');
            $table->bigInteger('nominal_diterima')->nullable();
            $table->string('keterangan', 255)->nullable();
            $table->timestamps();

            $table->unique(['setoran_tabungan_id', 'murid_id']);
        });

        Schema::create('mutasi_tabungan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tabungan_id')->constrained('tabungan')->restrictOnDelete();
            $table->date('tanggal');
            $table->string('jenis', 15);
            $table->bigInteger('nominal');
            $table->foreignId('setoran_tabungan_rincian_id')->nullable()->index()->constrained('setoran_tabungan_rincian')->restrictOnDelete();
            $table->foreignId('pembayaran_id')->nullable()->index()->constrained('pembayaran')->restrictOnDelete();
            $table->foreignId('akun_kas_id')->nullable()->constrained('akun_kas')->restrictOnDelete();
            $table->string('penerima', 100)->nullable();
            $table->boolean('pembagian_akhir_tahun')->default(false);
            $table->string('keterangan', 255)->nullable();
            $table->foreignId('membatalkan_id')->nullable()->unique()->constrained('mutasi_tabungan')->restrictOnDelete();
            $table->foreignId('dicatat_oleh_id')->constrained('akun')->restrictOnDelete();
            $table->timestamp('created_at')->nullable();

            $table->index(['tabungan_id', 'tanggal']);
        });

        Schema::table('transaksi_kas', function (Blueprint $table) {
            $table->foreign('setoran_tabungan_id')->references('id')->on('setoran_tabungan')->restrictOnDelete();
            $table->foreign('mutasi_tabungan_id')->references('id')->on('mutasi_tabungan')->restrictOnDelete();
        });

        DB::statement('ALTER TABLE tabungan ADD CONSTRAINT tabungan_saldo_check CHECK (saldo >= 0)');
        DB::statement('ALTER TABLE mutasi_tabungan ADD CONSTRAINT mutasi_tabungan_nominal_check CHECK (nominal > 0)');
        DB::statement('ALTER TABLE setoran_tabungan_rincian ADD CONSTRAINT setoran_rincian_dicatat_check CHECK (nominal_dicatat > 0)');
        DB::statement('ALTER TABLE setoran_tabungan_rincian ADD CONSTRAINT setoran_rincian_diterima_check CHECK (nominal_diterima IS NULL OR nominal_diterima >= 0)');
    }

    /**
     * Menghapus rujukan asing di transaksi_kas, lalu tabel tabungan.
     */
    public function down(): void
    {
        Schema::table('transaksi_kas', function (Blueprint $table) {
            $table->dropForeign(['setoran_tabungan_id']);
            $table->dropForeign(['mutasi_tabungan_id']);
        });

        Schema::dropIfExists('mutasi_tabungan');
        Schema::dropIfExists('setoran_tabungan_rincian');
        Schema::dropIfExists('setoran_tabungan');
        Schema::dropIfExists('tabungan');
    }
};
