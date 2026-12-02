<?php

use App\Actions\Sistem\UsernameAkun;
use App\Models\Sistem\Akun;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Mengisi username dari email untuk akun yang belum punya, lalu mewajibkan kolomnya
     * (alur 3, Keputusan 6 spec 1.3).
     */
    public function up(): void
    {
        $pembuat = app(UsernameAkun::class);

        Akun::query()->whereNull('username')->orderBy('id')->each(function (Akun $akun) use ($pembuat) {
            $akun->forceFill(['username' => $pembuat->saran($akun->email, $akun->id)])->saveQuietly();
        });

        Schema::table('akun', function (Blueprint $table) {
            $table->string('username', 50)->nullable(false)->change();
        });
    }

    /**
     * Mengembalikan kolom username menjadi boleh kosong. Username yang sudah terisi dibiarkan.
     */
    public function down(): void
    {
        Schema::table('akun', function (Blueprint $table) {
            $table->string('username', 50)->nullable()->change();
        });
    }
};
