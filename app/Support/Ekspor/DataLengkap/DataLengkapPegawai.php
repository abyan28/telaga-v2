<?php

namespace App\Support\Ekspor\DataLengkap;

use App\Models\Sistem\Akun;
use App\Support\Ekspor\BukuDataLengkap;
use App\Support\Ekspor\DataLengkap;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Data lengkap pegawai: akun dan seluruh isi profil kepegawaian dalam satu lembar (Task 11.6).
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
        return $kueri->with(['peran', 'profilPegawai']);
    }

    /**
     * {@inheritDoc}
     */
    public function lembar(Collection $catatan): array
    {
        $baris = [];

        foreach ($catatan as $akun) {
            /** @var Akun $akun */
            $profil = $akun->profilPegawai;
            $baris[] = array_map(fn (mixed $nilai): mixed => BukuDataLengkap::nilai($nilai), [
                $akun->nama, $akun->email, $akun->username, $akun->no_hp, $akun->peran->pluck('nama'), $akun->status, $akun->wajib_absen,
                $profil?->nip, $profil?->jabatan, $profil?->gelar, $profil?->nik, $profil?->nuptk, $profil?->jenis_kelamin,
                $profil?->tempat_lahir, $profil?->tanggal_lahir, $profil?->pendidikan_terakhir, $profil?->jurusan,
                $profil?->status_kepegawaian, $profil?->mulai_mengajar, $profil?->sertifikasi_pendidik, $profil?->alamat,
            ]);
        }

        return [
            [
                'nama' => 'Pegawai',
                'judul' => [
                    'Nama', 'Email', 'Username', 'Nomor HP', 'Peran', 'Status Akun', 'Wajib Absen', 'NIP', 'Jabatan', 'Gelar', 'NIK', 'NUPTK',
                    'Jenis Kelamin', 'Tempat Lahir', 'Tanggal Lahir', 'Pendidikan Terakhir', 'Jurusan', 'Status Kepegawaian',
                    'Mulai Mengajar', 'Sertifikasi Pendidik', 'Alamat',
                ],
                'baris' => $baris,
                'kolomTeks' => [3, 7, 10, 11],
            ],
        ];
    }
}
