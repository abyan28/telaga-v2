<?php

namespace Tests\Support;

use App\Enums\Kesiswaan\StatusMurid;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\PenempatanKelas;

/**
 * Pembantu tes untuk data murid dan penempatan kelas, langsung ke database tanpa action.
 */
trait DataMuridUji
{
    /**
     * Membuat murid. `$ubah` menimpa isian bawaan factory (Aktif, tanpa NIK).
     *
     * @param  array<string, mixed>  $ubah
     */
    protected function buatMurid(array $ubah = []): Murid
    {
        return Murid::factory()->create($ubah);
    }

    /**
     * Menempatkan murid di kelas langsung ke database.
     */
    protected function tempatkan(Murid $murid, Kelas $kelas, string $mulai, ?string $selesai = null): PenempatanKelas
    {
        return PenempatanKelas::query()->create([
            'murid_id' => $murid->id,
            'kelas_id' => $kelas->id,
            'tanggal_mulai' => $mulai,
            'tanggal_selesai' => $selesai,
        ]);
    }

    /**
     * Isian biodata yang sah untuk SimpanMurid. `$ubah` menimpa sebagian isian.
     *
     * @param  array<string, mixed>  $ubah
     * @return array<string, mixed>
     */
    protected function isianMurid(array $ubah = []): array
    {
        return array_merge([
            'nama_lengkap' => 'Budi Santoso',
            'jenis_kelamin' => 'L',
            'tanggal_aktif' => '2026-07-12',
        ], $ubah);
    }

    /**
     * Isian biodata yang lengkap (semua kelompok isian), untuk menguji penyimpanan semua kolom.
     *
     * @return array<string, mixed>
     */
    protected function isianMuridLengkap(): array
    {
        return [
            'nis' => '1012332150027001',
            'nisn' => '0123456789',
            'nik' => '3215010101200001',
            'no_kk' => '3215010101200002',
            'nama_lengkap' => 'Siti Aminah',
            'nama_panggilan' => 'Siti',
            'jenis_kelamin' => 'P',
            'agama' => 'islam',
            'tempat_lahir' => 'Karawang',
            'tanggal_lahir' => '2021-03-04',
            'anak_ke' => 2,
            'jumlah_saudara' => 3,
            'kewarganegaraan' => 'wni',
            'bahasa_sehari_hari' => 'Indonesia',
            'riwayat_penyakit' => 'Alergi udang',
            'alamat_jalan' => 'Jl. Melati No. 5',
            'alamat_rt' => '04',
            'alamat_rw' => '12',
            'kode_pos' => '41371',
            'ayah_status' => 'hidup',
            'ayah_nama' => 'Ahmad',
            'ayah_nik' => '3215010101800003',
            'ayah_tempat_lahir' => 'Karawang',
            'ayah_tanggal_lahir' => '1985-05-05',
            'ayah_agama' => 'islam',
            'ayah_pendidikan' => 'd4_s1',
            'ayah_pekerjaan' => 'lainnya',
            'ayah_pekerjaan_lainnya' => 'Petani',
            'ayah_penghasilan' => '2_5jt_3_5jt',
            'ayah_alamat' => 'Sama dengan anak',
            'ayah_no_hp' => '081234567890',
            'ibu_status' => 'hidup',
            'ibu_nama' => 'Fatimah',
            'ibu_pekerjaan' => 'guru_dosen',
            'ibu_pekerjaan_lainnya' => 'Seharusnya dibuang',
            'sudah_mengaji' => true,
            'tempat_mengaji' => 'TPQ Nurul Huda',
            'metode_mengaji' => 'Iqro',
            'jilid_mengaji' => '2',
            'riwayat_belajar' => 'paud',
            'tempat_belajar' => 'PAUD Ceria',
            'ukuran_baju' => 'M',
            'tanggal_aktif' => '2026-07-12',
        ];
    }

    /**
     * Status murid dari database, untuk pernyataan tes yang ringkas.
     */
    protected function statusDari(Murid $murid): StatusMurid
    {
        return $murid->fresh()->status;
    }
}
