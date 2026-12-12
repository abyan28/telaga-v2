<?php

namespace Tests\Support;

use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Kesiswaan\TingkatWilayah;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\PenempatanKelas;
use App\Models\Kesiswaan\Wilayah;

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
     * Isian biodata yang sah untuk menambah murid lewat SimpanMurid: semua isian wajib terisi. `$ubah` menimpa
     * sebagian isian.
     *
     * @param  array<string, mixed>  $ubah
     * @return array<string, mixed>
     */
    protected function isianMurid(array $ubah = []): array
    {
        $isian = [
            'nama_lengkap' => 'Budi Santoso',
            'nama_panggilan' => 'Budi',
            'jenis_kelamin' => 'L',
            'agama' => 'islam',
            'nik' => (string) (3215010101000000 + ++$this->urutNikMurid),
            'no_kk' => '3215010101220099',
            'tempat_lahir' => 'Karawang',
            'tanggal_lahir' => '2021-03-04',
            'anak_ke' => 1,
            'jumlah_saudara' => 0,
            'kewarganegaraan' => 'wni',
            'bahasa_sehari_hari' => 'Indonesia',
            'alamat_jalan' => 'Jl. Uji No. 1',
            'alamat_rt' => '1',
            'alamat_rw' => '2',
            'kode_wilayah' => $this->desaMurid(),
            'sudah_mengaji' => false,
            'riwayat_belajar' => 'belum',
            'ukuran_baju' => 'M',
            'tanggal_aktif' => '2026-07-12',
        ];

        foreach (['ayah' => ['Santoso', '3215010101900001', '081234567890'], 'ibu' => ['Siti Aminah', '3215014101920002', '081298765432']] as $orangTua => [$nama, $nik, $hp]) {
            $isian += [
                "{$orangTua}_status" => 'hidup',
                "{$orangTua}_nama" => $nama,
                "{$orangTua}_nik" => $nik,
                "{$orangTua}_tempat_lahir" => 'Bekasi',
                "{$orangTua}_tanggal_lahir" => '1990-01-01',
                "{$orangTua}_agama" => 'islam',
                "{$orangTua}_pendidikan" => 'd4_s1',
                "{$orangTua}_pekerjaan" => 'pegawai_swasta',
                "{$orangTua}_penghasilan" => '2_5jt_3_5jt',
                "{$orangTua}_no_hp" => $hp,
            ];
        }

        return array_merge($isian, $ubah);
    }

    /** Pembeda NIK antarmurid dalam satu tes. */
    private int $urutNikMurid = 0;

    /**
     * Kode desa untuk isian alamat, dibuat beserta induknya bila belum ada (data wilayah tidak dimuat seeder).
     */
    private function desaMurid(): string
    {
        foreach ([
            ['32', null, 'Jawa Barat', TingkatWilayah::Provinsi],
            ['32.15', '32', 'Kabupaten Karawang', TingkatWilayah::Kabupaten],
            ['32.15.01', '32.15', 'Klari', TingkatWilayah::Kecamatan],
            ['32.15.01.2001', '32.15.01', 'Duren', TingkatWilayah::Desa],
        ] as [$kode, $induk, $nama, $tingkat]) {
            Wilayah::query()->firstOrCreate(['kode' => $kode], ['kode_induk' => $induk, 'nama' => $nama, 'tingkat' => $tingkat, 'kode_pos' => $tingkat === TingkatWilayah::Desa ? '41371' : null, 'aktif' => true]);
        }

        return '32.15.01.2001';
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
            'kode_wilayah' => $this->desaMurid(),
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
            'ibu_nik' => '3215014101850004',
            'ibu_tempat_lahir' => 'Karawang',
            'ibu_tanggal_lahir' => '1987-07-07',
            'ibu_agama' => 'islam',
            'ibu_pendidikan' => 'd4_s1',
            'ibu_pekerjaan' => 'guru_dosen',
            'ibu_pekerjaan_lainnya' => 'Seharusnya dibuang',
            'ibu_penghasilan' => '2_5jt_3_5jt',
            'ibu_no_hp' => '081298765432',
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
