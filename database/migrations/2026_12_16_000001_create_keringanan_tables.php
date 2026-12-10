<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keringanan per murid, catatan keringanan tagihan, pengecualian tunggakan PPDB, dan kolom keringanan di tagihan
 * (alur 6 Keringanan, alur 5 Pendaftaran; spec 11.14).
 */
return new class extends Migration
{
    /**
     * Membuat tabel dan kolom baru.
     */
    public function up(): void
    {
        Schema::create('keringanan_murid', function (Blueprint $table) {
            $table->id();
            $table->foreignId('murid_id')->constrained('murid')->restrictOnDelete();
            $table->string('sasaran', 15);
            $table->unsignedTinyInteger('persen');
            $table->string('kategori', 20);
            $table->string('keterangan', 500);
            $table->date('berlaku_mulai')->nullable();
            $table->date('berlaku_sampai')->nullable();
            $table->string('status', 10)->default('diajukan');
            $table->foreignId('diajukan_oleh_id')->nullable()->constrained('akun')->restrictOnDelete();
            $table->dateTime('diajukan_pada');
            $table->foreignId('diputuskan_oleh_id')->nullable()->constrained('akun')->restrictOnDelete();
            $table->dateTime('diputuskan_pada')->nullable();
            $table->string('catatan_keputusan', 500)->nullable();
            $table->string('alasan_pencabutan', 500)->nullable();
            $table->foreignId('pencabutan_diajukan_oleh_id')->nullable()->constrained('akun')->restrictOnDelete();
            $table->dateTime('pencabutan_diajukan_pada')->nullable();
            $table->foreignId('diakhiri_oleh_id')->nullable()->constrained('akun')->restrictOnDelete();
            $table->dateTime('diakhiri_pada')->nullable();
            $table->timestamps();

            $table->index(['murid_id', 'sasaran', 'status']);
            $table->index(['status', 'diajukan_pada']);
        });

        Schema::create('keringanan_tagihan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('murid_id')->nullable()->constrained('murid')->restrictOnDelete();
            $table->string('jenis', 15);
            $table->unsignedBigInteger('sisa_sebelum');
            $table->unsignedBigInteger('sisa_sesudah');
            $table->string('alasan');
            $table->foreignId('dibuat_oleh_id')->nullable()->constrained('akun')->restrictOnDelete();
            $table->timestamps();

            $table->index('created_at');
        });

        Schema::table('tagihan', function (Blueprint $table) {
            $table->unsignedBigInteger('nominal_penuh')->nullable()->after('nominal');
            $table->foreignId('keringanan_murid_id')->nullable()->after('nominal_penuh')->constrained('keringanan_murid')->restrictOnDelete();
            $table->unsignedBigInteger('potongan_keringanan')->default(0)->after('keringanan_murid_id');
        });

        Schema::create('pengecualian_tunggakan_ppdb', function (Blueprint $table) {
            $table->id();
            $table->foreignId('akun_id')->constrained('akun')->restrictOnDelete();
            $table->foreignId('periode_ppdb_id')->constrained('periode_ppdb')->restrictOnDelete();
            $table->string('alasan', 500);
            $table->foreignId('dibuat_oleh_id')->nullable()->constrained('akun')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['akun_id', 'periode_ppdb_id']);
        });
    }

    /**
     * Menghapus tabel dan kolom baru.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengecualian_tunggakan_ppdb');

        Schema::table('tagihan', function (Blueprint $table) {
            $table->dropConstrainedForeignId('keringanan_murid_id');
            $table->dropColumn(['nominal_penuh', 'potongan_keringanan']);
        });

        Schema::dropIfExists('keringanan_tagihan');
        Schema::dropIfExists('keringanan_murid');
    }
};
