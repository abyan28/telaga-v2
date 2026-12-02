<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Membuat tabel token_akun untuk tautan aktivasi, aktivasi ulang, dan
     * konfirmasi ganti email (docs/database.md). Token asli hanya ada di tautan.
     */
    public function up(): void
    {
        Schema::create('token_akun', function (Blueprint $table) {
            $table->id();
            $table->foreignId('akun_id')->constrained('akun')->restrictOnDelete();
            $table->string('jenis', 20)->index();
            $table->char('token_hash', 64)->unique();
            $table->string('email_tujuan')->nullable();
            $table->dateTime('kedaluwarsa_pada');
            $table->dateTime('dipakai_pada')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Menghapus tabel token_akun.
     */
    public function down(): void
    {
        Schema::dropIfExists('token_akun');
    }
};
