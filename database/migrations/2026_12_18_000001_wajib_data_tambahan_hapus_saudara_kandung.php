<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Task 12.5: jumlah saudara kandung cukup satu kolom (`jumlah_saudara`), dan penanda data tambahan lengkap
     * dikosongkan untuk murid yang belum memenuhi daftar isian wajib yang baru.
     */
    public function up(): void
    {
        DB::table('murid')->whereNull('jumlah_saudara')->update(['jumlah_saudara' => DB::raw('saudara_kandung')]);

        Schema::table('murid', function (Blueprint $table): void {
            $table->dropColumn('saudara_kandung');
        });

        $tidakAda = ['meninggal', 'tidak_diketahui'];

        DB::table('murid')
            ->whereNotNull('data_tambahan_lengkap_pada')
            ->where(function ($kurang) use ($tidakAda): void {
                $kurang->whereNull('nama_kepala_keluarga')->orWhereNull('cita_cita')->orWhereNull('hobi');

                foreach (['ayah', 'ibu'] as $orangTua) {
                    $kurang->orWhere(fn ($q) => $q
                        ->where(fn ($ada) => $ada->whereNull("{$orangTua}_status")->orWhereNotIn("{$orangTua}_status", $tidakAda))
                        ->where(fn ($kosong) => $kosong->whereNull("{$orangTua}_kewarganegaraan")->orWhereNull("{$orangTua}_domisili")));
                }

                $kurang->orWhere(fn ($q) => $q
                    ->whereIn('ayah_status', $tidakAda)
                    ->whereIn('ibu_status', $tidakAda)
                    ->where(function ($wali): void {
                        foreach (['nama', 'nik', 'tempat_lahir', 'tanggal_lahir', 'pendidikan', 'pekerjaan', 'penghasilan', 'no_hp'] as $kolom) {
                            $wali->orWhereNull("wali_{$kolom}");
                        }
                    }));
            })
            ->update(['data_tambahan_lengkap_pada' => null]);
    }

    public function down(): void
    {
        Schema::table('murid', function (Blueprint $table): void {
            $table->unsignedTinyInteger('saudara_kandung')->nullable();
        });
    }
};
