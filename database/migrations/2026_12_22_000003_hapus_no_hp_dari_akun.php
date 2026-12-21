<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Nomor HP tidak disimpan di akun (Task 14.14, keputusan 118): milik pegawai ada di `pegawai.no_hp`, milik wali dibaca
 * dari data orang tua murid yang tertaut.
 */
return new class extends Migration
{
    /**
     * Memindahkan nomor HP akun ke data pegawai yang masih kosong nomornya, lalu menghapus kolomnya.
     */
    public function up(): void
    {
        DB::table('pegawai')
            ->whereNotNull('akun_id')
            ->where(fn ($q) => $q->whereNull('no_hp')->orWhere('no_hp', ''))
            ->orderBy('id')
            ->each(function (object $pegawai): void {
                $nomor = DB::table('akun')->where('id', $pegawai->akun_id)->value('no_hp');

                if (filled($nomor)) {
                    DB::table('pegawai')->where('id', $pegawai->id)->update(['no_hp' => $nomor]);
                }
            });

        Schema::table('akun', function (Blueprint $table) {
            $table->dropColumn('no_hp');
        });
    }

    /**
     * Mengembalikan kolom kosong. Isinya tidak dipulihkan karena nomor sudah pindah ke data pegawai.
     */
    public function down(): void
    {
        Schema::table('akun', function (Blueprint $table) {
            $table->string('no_hp', 20)->nullable()->after('username');
        });
    }
};
