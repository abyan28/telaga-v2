<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /** Tabel yang alamatnya dapat dibuka wali, dan kini memakai slug acak (Task 14.26 lanjutan). */
    private const TABEL = ['pendaftaran', 'rapor', 'pembayaran', 'dokumen_pendaftaran', 'dokumen_murid', 'pengajuan_izin', 'lampiran_pengumuman'];

    /**
     * Menambah kolom `slug` (kode acak 12 huruf kecil dan angka) agar alamat rapor, kuitansi, pendaftaran, dan berkas
     * tidak dapat ditebak dengan mengubah angka id. Baris yang sudah ada diberi slug saat ini juga. Aman diulang.
     */
    public function up(): void
    {
        foreach (self::TABEL as $tabel) {
            if (! Schema::hasColumn($tabel, 'slug')) {
                Schema::table($tabel, function (Blueprint $table) {
                    $table->char('slug', 12)->nullable()->after('id');
                });
            }

            $sudah = DB::table($tabel)->whereNotNull('slug')->pluck('slug')->flip();

            foreach (DB::table($tabel)->whereNull('slug')->pluck('id') as $id) {
                do {
                    $slug = Str::lower(Str::random(12));
                } while ($sudah->has($slug));

                $sudah[$slug] = true;
                DB::table($tabel)->where('id', $id)->update(['slug' => $slug]);
            }

            Schema::table($tabel, function (Blueprint $table) {
                $table->char('slug', 12)->nullable(false)->unique()->change();
            });
        }
    }

    /**
     * Mengembalikan keadaan semula.
     */
    public function down(): void
    {
        foreach (self::TABEL as $tabel) {
            Schema::table($tabel, function (Blueprint $table) {
                $table->dropUnique(['slug']);
                $table->dropColumn('slug');
            });
        }
    }
};
