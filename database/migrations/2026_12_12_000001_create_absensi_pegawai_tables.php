<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Titik lokasi absen, absensi pegawai (alur 10, db titik_absen dan absensi_pegawai), dan tanggal mulai wajib absen di akun.
 */
return new class extends Migration
{
    /**
     * Membuat tabelnya, lalu menandai Guru dan Kepala RA yang sudah ada sebagai wajib absen sejak hari ini.
     */
    public function up(): void
    {
        Schema::table('akun', function (Blueprint $table) {
            $table->date('wajib_absen_sejak')->nullable()->after('wajib_absen');
        });

        Schema::create('titik_absen', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100)->unique();
            $table->decimal('lintang', 10, 7);
            $table->decimal('bujur', 10, 7);
            $table->unsignedSmallInteger('radius')->default(20);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('absensi_pegawai', function (Blueprint $table) {
            $table->id();
            $table->foreignId('akun_id')->constrained('akun')->restrictOnDelete();
            $table->date('tanggal');
            $table->time('jam_masuk')->nullable();
            $table->foreignId('titik_masuk_id')->nullable()->constrained('titik_absen')->restrictOnDelete();
            $table->unsignedSmallInteger('jarak_masuk')->nullable();
            $table->unsignedSmallInteger('akurasi_masuk')->nullable();
            $table->time('jam_pulang')->nullable();
            $table->foreignId('titik_pulang_id')->nullable()->constrained('titik_absen')->restrictOnDelete();
            $table->unsignedSmallInteger('jarak_pulang')->nullable();
            $table->unsignedSmallInteger('akurasi_pulang')->nullable();
            $table->time('jam_masuk_resmi')->nullable();
            $table->time('jam_pulang_resmi')->nullable();
            $table->string('keterangan', 255)->nullable();
            $table->foreignId('dikoreksi_oleh_id')->nullable()->constrained('akun')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['akun_id', 'tanggal']);
            $table->index('tanggal');
        });

        $idPegawai = DB::table('akun_peran')->join('peran', 'peran.id', '=', 'akun_peran.peran_id')
            ->whereIn('peran.kode', ['guru', 'kepala_ra'])->pluck('akun_peran.akun_id');

        DB::table('akun')->whereIn('id', $idPegawai)->update(['wajib_absen' => true]);
        DB::table('akun')->where('wajib_absen', true)->update(['wajib_absen_sejak' => now()->toDateString()]);
    }

    /**
     * Menghapus tabel dan kolomnya.
     */
    public function down(): void
    {
        Schema::dropIfExists('absensi_pegawai');
        Schema::dropIfExists('titik_absen');
        Schema::table('akun', fn (Blueprint $table) => $table->dropColumn('wajib_absen_sejak'));
    }
};
