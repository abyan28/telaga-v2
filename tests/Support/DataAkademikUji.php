<?php

namespace Tests\Support;

use App\Enums\Kesiswaan\JenisPenugasan;
use App\Enums\Kesiswaan\JenisSemester;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\PenugasanGuru;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Kesiswaan\Tingkat;
use App\Models\Sistem\Akun;

/**
 * Pembantu tes untuk data akademik (tahun ajaran, kelas, penugasan guru), langsung ke database tanpa action.
 */
trait DataAkademikUji
{
    /**
     * Membuat tahun ajaran dengan dua semester. `$awal` adalah tahun mulainya, misalnya 2027 untuk 2027/2028.
     */
    protected function buatTahun(int $awal = 2027, StatusTahunAjaran $status = StatusTahunAjaran::Disiapkan): TahunAjaran
    {
        $tahun = TahunAjaran::query()->create([
            'nama' => $awal.'/'.($awal + 1),
            'tanggal_mulai' => "{$awal}-07-12",
            'tanggal_selesai' => ($awal + 1).'-06-19',
            'status' => $status,
        ]);

        $tahun->semester()->create(['jenis' => JenisSemester::Ganjil, 'tanggal_mulai' => "{$awal}-07-12", 'tanggal_selesai' => "{$awal}-12-18"]);
        $tahun->semester()->create(['jenis' => JenisSemester::Genap, 'tanggal_mulai' => ($awal + 1).'-01-11', 'tanggal_selesai' => ($awal + 1).'-06-19']);

        return $tahun->load('semester');
    }

    /**
     * Membuat kelas di satu tahun ajaran. Tingkatnya Kelompok A kecuali `$kodeTingkat` diisi.
     */
    protected function buatKelas(TahunAjaran $tahun, string $nama = 'A1', string $kodeTingkat = 'A'): Kelas
    {
        return Kelas::query()->create([
            'tahun_ajaran_id' => $tahun->id,
            'tingkat_id' => Tingkat::query()->where('kode', $kodeTingkat)->value('id'),
            'nama' => $nama,
        ]);
    }

    /**
     * Membuat akun Guru yang aktif.
     */
    protected function buatGuru(?string $nama = null): Akun
    {
        return Akun::factory()->berperan(PeranBawaan::Guru)->create($nama === null ? [] : ['nama' => $nama]);
    }

    /**
     * Membuat penugasan langsung ke database.
     */
    protected function buatPenugasan(Kelas $kelas, Akun $guru, JenisPenugasan $jenis, string $mulai, ?string $selesai = null): PenugasanGuru
    {
        return PenugasanGuru::query()->create([
            'kelas_id' => $kelas->id,
            'akun_id' => $guru->id,
            'jenis' => $jenis,
            'tanggal_mulai' => $mulai,
            'tanggal_selesai' => $selesai,
        ]);
    }

    /**
     * Isian formulir tahun ajaran yang sah untuk SimpanTahunAjaran. `$ubah` menimpa sebagian isian.
     *
     * @param  array<string, string>  $ubah
     * @return array<string, string>
     */
    protected function isianTahun(int $awal = 2027, array $ubah = []): array
    {
        return array_merge([
            'nama' => $awal.'/'.($awal + 1),
            'tanggal_mulai' => "{$awal}-07-12",
            'tanggal_selesai' => ($awal + 1).'-06-19',
            'ganjil_mulai' => "{$awal}-07-12",
            'ganjil_selesai' => "{$awal}-12-18",
            'genap_mulai' => ($awal + 1).'-01-11',
            'genap_selesai' => ($awal + 1).'-06-19',
        ], $ubah);
    }
}
