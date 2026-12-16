<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Dasar absensi kartu NFC (Task 13.2, alur 10, db): nomor kartu pegawai, akun perangkat absensi, dan metode absen.
 */
return new class extends Migration
{
    /**
     * Menambah kolom dan tabelnya, lalu mengisi metode pada baris absensi yang sudah ada.
     */
    public function up(): void
    {
        Schema::table('pegawai', function (Blueprint $table) {
            $table->string('kartu_nfc', 32)->nullable()->unique();
        });

        Schema::create('perangkat_absen', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100)->unique();
            $table->foreignId('akun_id')->unique()->constrained('akun')->restrictOnDelete();
            $table->foreignId('titik_absen_id')->constrained('titik_absen')->restrictOnDelete();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::table('absensi_pegawai', function (Blueprint $table) {
            $table->string('metode_masuk', 10)->nullable()->after('akurasi_masuk');
            $table->string('metode_pulang', 10)->nullable()->after('akurasi_pulang');
        });

        // Absen dari ponsel selalu menulis titik. Koreksi Operator mengosongkannya, jadi jam tanpa titik adalah koreksi.
        foreach (['masuk', 'pulang'] as $arah) {
            DB::table('absensi_pegawai')->whereNotNull("jam_{$arah}")->whereNotNull("titik_{$arah}_id")->update(["metode_{$arah}" => 'ponsel']);
            DB::table('absensi_pegawai')->whereNotNull("jam_{$arah}")->whereNull("titik_{$arah}_id")->update(["metode_{$arah}" => 'koreksi']);
        }

        // Kepala RA ikut dapat mendaftarkan kartu pegawai lewat izin pegawai.kelola (keputusan pemilik projek 2026-12-16).
        $id = DB::table('peran')->where('kode', 'kepala_ra')->value('id');

        if ($id !== null) {
            DB::table('peran_izin')->insertOrIgnore(['peran_id' => $id, 'izin' => 'pegawai.kelola']);
        }
    }

    /**
     * Membuang kolom dan tabelnya, serta mencabut izin dari Kepala RA.
     */
    public function down(): void
    {
        Schema::table('absensi_pegawai', function (Blueprint $table) {
            $table->dropColumn(['metode_masuk', 'metode_pulang']);
        });
        Schema::dropIfExists('perangkat_absen');
        Schema::table('pegawai', function (Blueprint $table) {
            $table->dropUnique(['kartu_nfc']);
            $table->dropColumn('kartu_nfc');
        });

        $id = DB::table('peran')->where('kode', 'kepala_ra')->value('id');

        if ($id !== null) {
            DB::table('peran_izin')->where('peran_id', $id)->where('izin', 'pegawai.kelola')->delete();
        }
    }
};
