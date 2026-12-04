<?php

namespace Tests\Support;

use App\Enums\Ppdb\JenisPendaftaran;
use App\Enums\Ppdb\StatusPendaftaran;
use App\Enums\Ppdb\StatusPeriodePpdb;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Kesiswaan\Tingkat;
use App\Models\Ppdb\JenisDokumen;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Ppdb\PeriodePpdb;
use App\Models\Sistem\Akun;

/**
 * Pembantu tes untuk data PPDB (periode dan pendaftaran), langsung ke database tanpa action.
 */
trait DataPpdbUji
{
    /**
     * Membuat periode PPDB dengan tiga dokumen wajib bawaan.
     */
    protected function buatPeriode(TahunAjaran $tahun, StatusPeriodePpdb $status = StatusPeriodePpdb::Draf, int $kuota = 60): PeriodePpdb
    {
        $periode = PeriodePpdb::query()->create([
            'tahun_ajaran_id' => $tahun->id,
            'status' => $status,
            'kuota' => $kuota,
            'jatuh_tempo_uang_pangkal' => $tahun->tanggal_mulai->year.'-01-31',
        ]);
        $periode->dokumenWajib()->sync(JenisDokumen::query()->pluck('id')->all());

        return $periode;
    }

    /**
     * Membuat pendaftaran pada periode. Pendaftar dibuat baru jika `$akun` kosong. `$ubah` menimpa isian bawaan.
     *
     * @param  array<string, mixed>  $ubah
     */
    protected function buatPendaftaran(
        PeriodePpdb $periode,
        StatusPendaftaran $status = StatusPendaftaran::Dikirim,
        JenisPendaftaran $jenis = JenisPendaftaran::Ppdb,
        ?Akun $akun = null,
        array $ubah = [],
    ): Pendaftaran {
        $akun ??= Akun::factory()->create();

        return Pendaftaran::query()->create(array_merge([
            'periode_ppdb_id' => $periode->id,
            'akun_id' => $akun->id,
            'diisi_oleh_id' => $akun->id,
            'jenis' => $jenis,
            'tingkat_id' => Tingkat::query()->where('kode', 'A')->value('id'),
            'status' => $status,
            'nama_lengkap' => 'Anak Uji',
            'dikirim_pada' => $status === StatusPendaftaran::Draf ? null : now(),
        ], $ubah));
    }
}
