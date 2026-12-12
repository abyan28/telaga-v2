<?php

namespace App\Support\Ekspor\DataLengkap;

use App\Models\Sistem\Pegawai;
use App\Support\Ekspor\BukuDataLengkap;
use App\Support\Ekspor\DataLengkap;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Data lengkap pegawai: seluruh isi data pegawai dan akun yang terhubung dalam satu lembar (Task 11.6, 11.12).
 *
 * @phpstan-import-type Lembar from DataLengkap
 */
class DataLengkapPegawai implements DataLengkap
{
    /**
     * {@inheritDoc}
     */
    public function berkas(): string
    {
        return 'pegawai-lengkap';
    }

    /**
     * {@inheritDoc}
     */
    public function nama(): string
    {
        return 'pegawai';
    }

    /**
     * {@inheritDoc}
     */
    public function siapkan(Builder $kueri): Builder
    {
        return $kueri->with('akun.peran');
    }

    /**
     * {@inheritDoc}
     */
    public function lembar(Collection $catatan): array
    {
        $baris = [];

        foreach ($catatan as $pegawai) {
            /** @var Pegawai $pegawai */
            $akun = $pegawai->akun;
            $baris[] = array_map(fn (mixed $nilai): mixed => BukuDataLengkap::nilai($nilai), [
                $pegawai->nama, $akun?->email, $akun?->username, $pegawai->nomorHp(), $akun?->peran->pluck('nama'), $akun?->status, $akun?->wajib_absen,
                $pegawai->jabatan, $pegawai->fungsiBerlaku(), $pegawai->gelar, $pegawai->nik, $pegawai->nuptk, $pegawai->jenis_kelamin,
                $pegawai->tempat_lahir, $pegawai->tanggal_lahir, $pegawai->pendidikan_terakhir, $pegawai->jurusan,
                $pegawai->status_kepegawaian, $pegawai->mulai_mengajar, $pegawai->sertifikasi_pendidik, $pegawai->alamat,
            ]);
        }

        return [
            [
                'nama' => 'Pegawai',
                'judul' => [
                    'Nama', 'Email', 'Username', 'Nomor HP', 'Peran', 'Status Akun', 'Wajib Absen', 'Jabatan', 'Fungsi', 'Gelar', 'NIK', 'NUPTK',
                    'Jenis Kelamin', 'Tempat Lahir', 'Tanggal Lahir', 'Pendidikan Terakhir', 'Jurusan', 'Status Kepegawaian',
                    'Mulai Mengajar', 'Sertifikasi Pendidik', 'Alamat',
                ],
                'baris' => $baris,
                'kolomTeks' => [3, 7, 10, 11],
            ],
        ];
    }
}
