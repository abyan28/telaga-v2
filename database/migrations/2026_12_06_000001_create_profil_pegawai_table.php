<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Profil pegawai (spec 4A.5, db profil_pegawai). NIP dan jabatan pindah dari `akun` ke tabel ini, karena `akun` dipakai
 * semua pengguna termasuk wali. Nilai yang sudah terisi di `akun` disalin lebih dulu agar tidak hilang.
 */
return new class extends Migration
{
    /**
     * Membuat tabel `profil_pegawai`, menyalin NIP dan jabatan lama, lalu menghapus kedua kolom dari `akun`.
     */
    public function up(): void
    {
        Schema::create('profil_pegawai', function (Blueprint $table) {
            $table->id();
            $table->foreignId('akun_id')->unique()->constrained('akun')->restrictOnDelete();
            $table->string('nip', 30)->nullable();
            $table->string('jabatan', 100)->nullable();
            $table->string('gelar', 50)->nullable();
            $table->char('nik', 16)->nullable()->unique();
            $table->string('nuptk', 20)->nullable();
            $table->char('jenis_kelamin', 1)->nullable();
            $table->string('tempat_lahir', 100)->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->string('pendidikan_terakhir', 20)->nullable();
            $table->string('jurusan', 100)->nullable();
            $table->string('status_kepegawaian', 10)->nullable();
            $table->date('mulai_mengajar')->nullable();
            $table->boolean('sertifikasi_pendidik')->nullable();
            $table->string('alamat', 255)->nullable();
            $table->timestamps();
        });

        DB::table('akun')
            ->where(fn ($kueri) => $kueri->whereNotNull('nip')->orWhereNotNull('jabatan'))
            ->get(['id', 'nip', 'jabatan'])
            ->each(fn (object $akun) => DB::table('profil_pegawai')->insert([
                'akun_id' => $akun->id,
                'nip' => $akun->nip,
                'jabatan' => $akun->jabatan,
                'created_at' => now(),
                'updated_at' => now(),
            ]));

        Schema::table('akun', function (Blueprint $table) {
            $table->dropColumn(['nip', 'jabatan']);
        });
    }

    /**
     * Mengembalikan kolom `nip` dan `jabatan` ke `akun` beserta isinya, lalu menghapus `profil_pegawai`.
     */
    public function down(): void
    {
        Schema::table('akun', function (Blueprint $table) {
            $table->string('nip', 30)->nullable()->after('tanggal_calon_nonaktif');
            $table->string('jabatan', 100)->nullable()->after('nip');
        });

        DB::table('profil_pegawai')->get(['akun_id', 'nip', 'jabatan'])
            ->each(fn (object $profil) => DB::table('akun')->where('id', $profil->akun_id)->update(['nip' => $profil->nip, 'jabatan' => $profil->jabatan]));

        Schema::dropIfExists('profil_pegawai');
    }
};
