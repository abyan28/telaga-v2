<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Membuat tabel penghubung wali_murid (docs/database.md): satu anak boleh punya beberapa wali,
     * dan satu akun wali boleh punya beberapa anak. Tanpa kolom waktu, dan relasi RESTRICT.
     */
    public function up(): void
    {
        Schema::create('wali_murid', function (Blueprint $table) {
            $table->foreignId('akun_id')->constrained('akun')->restrictOnDelete();
            $table->foreignId('murid_id')->constrained('murid')->restrictOnDelete();

            $table->primary(['akun_id', 'murid_id']);
            $table->index('murid_id');
        });
    }

    /**
     * Menghapus tabel wali_murid.
     */
    public function down(): void
    {
        Schema::dropIfExists('wali_murid');
    }
};
