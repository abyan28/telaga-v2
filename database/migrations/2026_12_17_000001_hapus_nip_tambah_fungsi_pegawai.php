<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Task 12.4: NIP dihapus dari data pegawai dan surat, status PNS dan PPPK menjadi Lainnya, dan pegawai mendapat
 * kolom `fungsi`. Akun berperan Guru atau Kepala RA tidak butuh isian `fungsi`, karena fungsinya dibaca dari peran.
 */
return new class extends Migration
{
    /** Tanda isian surat lama => tanda isian penggantinya. */
    private const TANDA = [
        'data-id="nip"' => 'data-id="nuptk"',
        'data-id="nip_kepala"' => 'data-id="nuptk_kepala"',
    ];

    /**
     * Menambah `fungsi`, memindahkan data lama, lalu menghapus `nip`.
     */
    public function up(): void
    {
        Schema::table('pegawai', function (Blueprint $table) {
            $table->string('fungsi', 10)->default('tendik')->after('jabatan');
        });

        DB::table('pegawai')->whereIn('status_kepegawaian', ['pns', 'pppk'])->update(['status_kepegawaian' => 'lainnya']);

        Schema::table('pegawai', function (Blueprint $table) {
            $table->dropColumn('nip');
        });

        $this->gantiTanda(self::TANDA);

        DB::table('surat')->whereNotNull('isi_terbit')->update(['isi_terbit' => DB::raw("JSON_REMOVE(isi_terbit, '$.penanda.nip')")]);
    }

    /**
     * Mengembalikan kolom dan tanda isian. NIP dan status PNS atau PPPK yang sudah dihapus tidak dapat dipulihkan.
     */
    public function down(): void
    {
        Schema::table('pegawai', function (Blueprint $table) {
            $table->string('nip', 30)->nullable()->after('akun_id');
            $table->dropColumn('fungsi');
        });

        $this->gantiTanda(array_flip(self::TANDA));
    }

    /**
     * Mengganti tanda isian di template jenis surat dan isi surat.
     *
     * @param  array<string, string>  $tanda
     */
    private function gantiTanda(array $tanda): void
    {
        foreach ($tanda as $lama => $baru) {
            foreach (['jenis_surat' => 'template', 'surat' => 'isi'] as $tabel => $kolom) {
                DB::table($tabel)->where($kolom, 'like', "%{$lama}%")->update([$kolom => DB::raw("REPLACE({$kolom}, ".DB::getPdo()->quote($lama).', '.DB::getPdo()->quote($baru).')')]);
            }
        }
    }
};
