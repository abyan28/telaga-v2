<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Membuat tabel pengaturan (satu baris per pengaturan) dan nomor_urut
     * (penghitung nomor yang tidak boleh ganda), sesuai docs/database.md.
     */
    public function up(): void
    {
        Schema::create('pengaturan', function (Blueprint $table) {
            $table->id();
            $table->string('kunci', 100)->unique();
            $table->json('nilai')->nullable();
            $table->timestamps();
        });

        Schema::create('nomor_urut', function (Blueprint $table) {
            $table->id();
            $table->string('kunci', 50)->unique();
            $table->unsignedInteger('nomor_terakhir')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Menghapus kedua tabel.
     */
    public function down(): void
    {
        Schema::dropIfExists('nomor_urut');
        Schema::dropIfExists('pengaturan');
    }
};
