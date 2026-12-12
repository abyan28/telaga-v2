<?php

namespace Tests\Support;

use App\Actions\Ppdb\UnggahDokumenPendaftaran;
use App\Enums\Kesiswaan\TingkatWilayah;
use App\Enums\Ppdb\JenisPendaftaran;
use App\Enums\Ppdb\StatusPendaftaran;
use App\Enums\Ppdb\StatusPeriodePpdb;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Kesiswaan\Tingkat;
use App\Models\Kesiswaan\Wilayah;
use App\Models\Ppdb\JenisDokumen;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Ppdb\PeriodePpdb;
use App\Models\Sistem\Akun;
use Illuminate\Http\UploadedFile;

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

    /** Kode desa uji yang dibuat `buatWilayahUji()`. */
    protected string $desaUji = '32.15.01.2001';

    /**
     * Membuat satu rantai wilayah (provinsi sampai desa) untuk isian alamat, karena data wilayah tidak dimuat seeder.
     */
    protected function buatWilayahUji(): void
    {
        foreach ([
            ['32', null, 'Jawa Barat', TingkatWilayah::Provinsi, null],
            ['32.15', '32', 'Kabupaten Karawang', TingkatWilayah::Kabupaten, null],
            ['32.15.01', '32.15', 'Klari', TingkatWilayah::Kecamatan, null],
            [$this->desaUji, '32.15.01', 'Duren', TingkatWilayah::Desa, '41371'],
        ] as [$kode, $induk, $nama, $tingkat, $pos]) {
            Wilayah::query()->firstOrCreate(['kode' => $kode], ['kode_induk' => $induk, 'nama' => $nama, 'tingkat' => $tingkat, 'kode_pos' => $pos, 'aktif' => true]);
        }
    }

    /**
     * Isian formulir PPDB yang lengkap dan sah untuk dikirim (anak lahir 10 Maret 2022). Butuh `buatWilayahUji()`.
     *
     * @param  array<string, mixed>  $ubah
     * @return array<string, mixed>
     */
    protected function isianFormulirLengkap(array $ubah = []): array
    {
        $isian = [
            'nama_lengkap' => 'Budi Santoso',
            'nama_panggilan' => 'Budi',
            'nik' => '3215010101220001',
            'no_kk' => '3215010101220099',
            'jenis_kelamin' => 'L',
            'agama' => 'islam',
            'tempat_lahir' => 'Karawang',
            'tanggal_lahir' => '2022-03-10',
            'anak_ke' => '1',
            'jumlah_saudara' => '0',
            'kewarganegaraan' => 'wni',
            'bahasa_sehari_hari' => 'Indonesia, Sunda',
            'riwayat_penyakit' => '',
            'alamat_jalan' => 'Puri Kosambi Blok A1 No. 2',
            'alamat_rt' => '1',
            'alamat_rw' => '2',
            'kode_wilayah' => $this->desaUji,
            'kode_pos' => '41371',
            'sudah_mengaji' => '1',
            'tempat_mengaji' => 'Masjid Al Kautsar',
            'metode_mengaji' => 'Iqro',
            'jilid_mengaji' => '2',
            'riwayat_belajar' => 'paud',
            'tempat_belajar' => 'PAUD Melati',
            'ukuran_baju' => 'M',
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
                "{$orangTua}_pekerjaan_lainnya" => '',
                "{$orangTua}_penghasilan" => '2_5jt_3_5jt',
                "{$orangTua}_alamat" => '',
                "{$orangTua}_no_hp" => $hp,
            ];
        }

        return array_merge($isian, $ubah);
    }

    /**
     * Mengunggah semua dokumen wajib periode pendaftaran itu sebagai gambar, oleh pendaftarnya. Butuh `Storage::fake('local')`.
     */
    protected function unggahSemuaDokumen(Pendaftaran $pendaftaran, ?Akun $pelaku = null): void
    {
        foreach ($pendaftaran->periode->dokumenWajib as $jenis) {
            app(UnggahDokumenPendaftaran::class)->handle($pelaku ?? $pendaftaran->akun, $pendaftaran, $jenis, UploadedFile::fake()->image("{$jenis->kode}.jpg", 40, 40));
        }
    }
}
