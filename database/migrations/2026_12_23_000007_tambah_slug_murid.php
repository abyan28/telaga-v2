<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Kolom `slug` murid (Task 14.26): kode acak 12 huruf kecil dan angka untuk alamat halaman Profil Anak di portal wali,
     * agar alamatnya tidak dapat ditebak dengan mengubah angka id. Murid yang sudah ada diberi slug saat ini juga.
     * Aman diulang.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('murid', 'slug')) {
            Schema::table('murid', function (Blueprint $table) {
                $table->char('slug', 12)->nullable()->after('id');
            });
        }

        $sudah = DB::table('murid')->whereNotNull('slug')->pluck('slug')->flip();

        foreach (DB::table('murid')->whereNull('slug')->pluck('id') as $id) {
            do {
                $slug = Str::lower(Str::random(12));
            } while ($sudah->has($slug));

            $sudah[$slug] = true;
            DB::table('murid')->where('id', $id)->update(['slug' => $slug]);
        }

        Schema::table('murid', function (Blueprint $table) {
            $table->char('slug', 12)->nullable(false)->unique()->change();
        });
    }

    /**
     * Mengembalikan keadaan semula.
     */
    public function down(): void
    {
        Schema::table('murid', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn('slug');
        });
    }
};
