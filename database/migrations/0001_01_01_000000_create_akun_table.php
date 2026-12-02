<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Membuat tabel akun (pengganti users) beserta tabel teknis bawaan Laravel
     * yang berhubungan dengan login: password_reset_tokens dan sessions.
     */
    public function up(): void
    {
        Schema::create('akun', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->string('email')->unique();
            $table->string('username', 50)->nullable()->unique();
            $table->string('no_hp', 20)->nullable();
            $table->string('password')->nullable();
            $table->rememberToken();
            $table->string('status', 20)->default('belum_aktif');
            $table->string('nonaktif_karena', 20)->nullable();
            $table->foreignId('dinonaktifkan_oleh_id')->nullable()->constrained('akun')->restrictOnDelete();
            $table->dateTime('dinonaktifkan_pada')->nullable();
            $table->date('tanggal_calon_nonaktif')->nullable();
            $table->string('nip', 30)->nullable();
            $table->string('jabatan', 100)->nullable();
            $table->boolean('wajib_absen')->default(false);
            $table->dateTime('terakhir_login_pada')->nullable();
            $table->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Menghapus tabel yang dibuat di atas.
     */
    public function down(): void
    {
        Schema::dropIfExists('akun');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
