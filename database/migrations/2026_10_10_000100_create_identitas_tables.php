<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Identitas dasar: orang, profil wali, siswa, pegawai (BR-ID-001, BR-ID-002).
     * Akun `pengguna` wajib terkait tepat satu `orang`; username dan no_hp ditambahkan untuk login tiga identitas.
     */
    public function up(): void
    {
        Schema::create('orang', function (Blueprint $table) {
            $table->id('id_orang');
            $table->string('nama_lengkap', 150);
            $table->string('nama_panggilan', 50)->nullable();
            $table->enum('jenis_kelamin', ['laki_laki', 'perempuan'])->nullable();
            $table->string('tempat_lahir', 100)->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->string('agama', 20)->nullable();
            $table->string('warga_negara', 50)->nullable();
            $table->text('alamat')->nullable();
            $table->string('nomor_telepon', 30)->nullable();
            $table->string('email_kontak', 190)->nullable();
            $table->string('nomor_identitas', 32)->nullable()->unique();
            $table->enum('status', ['aktif', 'nonaktif'])->default('aktif');
            $table->timestamps();

            $table->index('nama_lengkap');
            $table->index('tanggal_lahir');
        });

        Schema::table('pengguna', function (Blueprint $table) {
            $table->unsignedBigInteger('id_orang')->after('id_pengguna');
            $table->string('username', 30)->nullable()->unique()->after('email');
            $table->string('no_hp', 20)->nullable()->unique()->after('username');
        });

        Schema::table('pengguna', function (Blueprint $table) {
            $table->string('email', 190)->nullable()->change();
            $table->unique('id_orang');
            $table->foreign('id_orang')->references('id_orang')->on('orang')->restrictOnDelete();
        });

        Schema::create('profil_wali', function (Blueprint $table) {
            $table->id('id_profil_wali');
            $table->unsignedBigInteger('id_orang')->unique();
            $table->string('agama', 20)->nullable();
            $table->enum('pendidikan_terakhir', ['S3', 'S2', 'S1', 'D4', 'D3', 'D2', 'D1', 'SMA', 'SMP', 'SD'])->nullable();
            $table->enum('pekerjaan', ['PNS', 'Swasta', 'Pedagang', 'TNI', 'POLRI', 'Guru', 'Lainnya'])->nullable();
            $table->string('pekerjaan_lain', 100)->nullable();
            $table->enum('penghasilan_bulanan', ['<1 juta', '1–2 juta', '3–5 juta', '>5 juta'])->nullable();
            $table->string('no_hp', 20)->nullable();
            $table->timestamps();

            $table->foreign('id_orang')->references('id_orang')->on('orang')->restrictOnDelete();
        });

        Schema::create('siswa', function (Blueprint $table) {
            $table->id('id_siswa');
            $table->unsignedBigInteger('id_orang')->unique();
            $table->string('nomor_induk', 20)->nullable()->unique();
            $table->string('nisn', 10)->nullable()->unique();
            $table->smallInteger('angkatan')->nullable();
            $table->date('tanggal_masuk')->nullable();
            $table->enum('status', ['calon', 'aktif', 'lulus', 'keluar'])->default('calon');
            $table->timestamps();

            $table->foreign('id_orang')->references('id_orang')->on('orang')->restrictOnDelete();
        });

        Schema::create('pegawai', function (Blueprint $table) {
            $table->id('id_pegawai');
            $table->unsignedBigInteger('id_orang')->unique();
            $table->string('nomor_pegawai', 30)->nullable()->unique();
            $table->string('nuptk', 20)->nullable()->unique();
            $table->string('pendidikan_terakhir', 100)->nullable();
            $table->string('keterangan_kepegawaian', 100)->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_berakhir')->nullable();
            $table->enum('status_kerja', ['aktif', 'nonaktif'])->default('aktif');
            $table->boolean('dipublikasikan')->default(false);
            $table->timestamps();

            $table->foreign('id_orang')->references('id_orang')->on('orang')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pegawai');
        Schema::dropIfExists('siswa');
        Schema::dropIfExists('profil_wali');

        Schema::table('pengguna', function (Blueprint $table) {
            $table->dropForeign(['id_orang']);
            $table->dropUnique(['id_orang']);
            $table->dropColumn(['id_orang', 'username', 'no_hp']);
        });

        Schema::dropIfExists('orang');
    }
};
