<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Daftar nama bank dan dompet digital untuk pilihan bank (Task 13.1). Tidak merujuk dan tidak dirujuk tabel lain.
     */
    public function up(): void
    {
        Schema::create('bank', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 50)->unique();
            $table->string('jenis', 15);
            $table->string('kelompok', 15);
            $table->timestamps();
        });
    }

    /**
     * Menghapus tabel bank.
     */
    public function down(): void
    {
        Schema::dropIfExists('bank');
    }
};
