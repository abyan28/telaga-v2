<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Isian buku induk (alur 9, Buku induk; spec 7.9): kolom baru murid, pemeriksaan kesehatan per semester, dan izin
     * mencetak untuk Operator dan Kepala RA yang sudah ada.
     */
    public function up(): void
    {
        Schema::table('murid', function (Blueprint $table): void {
            $table->string('golongan_darah', 2)->nullable();
            $table->unsignedTinyInteger('saudara_kandung')->nullable();
            $table->unsignedTinyInteger('saudara_tiri')->nullable();
            $table->unsignedTinyInteger('saudara_angkat')->nullable();
            $table->string('ciri_khusus')->nullable();
            $table->string('asal_ra_tk', 150)->nullable();
            $table->string('sekolah_lanjutan', 150)->nullable();
            $table->string('no_ijazah', 50)->nullable();
            $table->date('tanggal_ijazah')->nullable();
        });

        Schema::create('pemeriksaan_kesehatan', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('murid_id')->constrained('murid')->cascadeOnDelete();
            $table->foreignId('semester_id')->constrained('semester')->cascadeOnDelete();
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();

            foreach (['mata', 'telinga', 'mulut', 'gigi', 'hidung', 'kulit', 'anggota_badan'] as $bagian) {
                $table->string($bagian, 10);
            }

            $table->string('catatan')->nullable();
            $table->foreignId('diperiksa_oleh')->nullable()->constrained('akun')->nullOnDelete();
            $table->timestamps();
            $table->unique(['murid_id', 'semester_id']);
        });

        $peran = DB::table('peran')->whereIn('kode', ['operator', 'kepala_ra'])->pluck('id');

        foreach ($peran as $id) {
            DB::table('peran_izin')->insertOrIgnore(['peran_id' => $id, 'izin' => 'rapor.buku_induk']);
        }
    }

    /**
     * Menghapus tabel, kolom, dan izin itu.
     */
    public function down(): void
    {
        DB::table('peran_izin')->where('izin', 'rapor.buku_induk')->delete();
        Schema::dropIfExists('pemeriksaan_kesehatan');
        Schema::table('murid', function (Blueprint $table): void {
            $table->dropColumn(['golongan_darah', 'saudara_kandung', 'saudara_tiri', 'saudara_angkat', 'ciri_khusus', 'asal_ra_tk', 'sekolah_lanjutan', 'no_ijazah', 'tanggal_ijazah']);
        });
    }
};
