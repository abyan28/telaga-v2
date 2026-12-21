<?php

namespace Database\Seeders;

use App\Actions\Kesiswaan\SimpanMurid;
use App\Actions\Kesiswaan\TempatkanMurid;
use App\Actions\Wali\BuatAkunWali;
use App\Actions\Wali\TautkanWali;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Sistem\Akun;
use Illuminate\Database\Seeder;

/**
 * Data contoh: enam murid fiktif Aktif, tiga di kelas A1 dan tiga di B1 pada tahun ajaran Aktif, beserta tautan walinya:
 * akun `wali` memegang dua anak (Aisyah dan Bima), dan Aisyah punya dua wali (`wali` dan akun ibu yang belum aktif).
 * Hanya untuk pengembangan. Nama, NIK, dan data lain sepenuhnya rekaan, bukan data anak sungguhan.
 */
class MuridContohSeeder extends Seeder
{
    /** @var array<int, array{nama: string, kelamin: string, kelas: string, lahir: string, nik: string|null}> */
    private const MURID = [
        ['nama' => 'Aisyah Putri Contoh', 'kelamin' => 'P', 'kelas' => 'A1', 'lahir' => '2022-02-14', 'nik' => '3215000000000001'],
        ['nama' => 'Bima Saputra Contoh', 'kelamin' => 'L', 'kelas' => 'A1', 'lahir' => '2022-05-03', 'nik' => '3215000000000002'],
        ['nama' => 'Citra Lestari Contoh', 'kelamin' => 'P', 'kelas' => 'A1', 'lahir' => '2022-09-21', 'nik' => null],
        ['nama' => 'Dimas Pratama Contoh', 'kelamin' => 'L', 'kelas' => 'B1', 'lahir' => '2021-01-10', 'nik' => '3215000000000004'],
        ['nama' => 'Evi Rahmawati Contoh', 'kelamin' => 'P', 'kelas' => 'B1', 'lahir' => '2021-04-18', 'nik' => '3215000000000005'],
        ['nama' => 'Fajar Nugraha Contoh', 'kelamin' => 'L', 'kelas' => 'B1', 'lahir' => '2021-08-27', 'nik' => null],
    ];

    /**
     * Membuat murid contoh jika belum ada murid sama sekali dan tahun ajaran Aktif sudah ada.
     */
    public function run(): void
    {
        $tahun = TahunAjaran::aktif();

        if (Murid::query()->exists() || $tahun === null) {
            return;
        }

        $admin = Akun::query()->where('username', 'admin')->firstOrFail();

        /** @var array<string, Murid> $daftar */
        $daftar = [];

        foreach (self::MURID as $data) {
            $murid = $daftar[$data['nama']] = app(SimpanMurid::class)->buat($admin, [
                'nama_lengkap' => $data['nama'],
                'nama_panggilan' => explode(' ', $data['nama'])[0],
                'jenis_kelamin' => $data['kelamin'],
                'tanggal_lahir' => $data['lahir'],
                'nik' => $data['nik'],
                'agama' => 'islam',
                'kewarganegaraan' => 'wni',
                'tempat_lahir' => 'Karawang',
                'tanggal_aktif' => $tahun->tanggal_mulai->toDateString(),
            ]);

            $kelas = Kelas::query()->where('tahun_ajaran_id', $tahun->id)->where('nama', $data['kelas'])->first();

            if ($kelas !== null) {
                app(TempatkanMurid::class)->handle($admin, $murid, $kelas, $tahun->tanggal_mulai);
            }
        }

        $aisyah = $daftar['Aisyah Putri Contoh'];
        $wali = Akun::query()->where('username', 'wali')->first();

        if ($wali !== null) {
            app(TautkanWali::class)->handle($admin, $wali, $aisyah);
            app(TautkanWali::class)->handle($admin, $wali, $daftar['Bima Saputra Contoh']);
        }

        // Akun wali kedua, untuk Citra: akun Belum aktif, tanpa email terkirim. Satu murid hanya punya satu akun wali (Task 14.13).
        app(BuatAkunWali::class)->handle($admin, ['nama' => 'Ibu Citra Contoh', 'email' => 'wali.ibu@contoh.test'], [$daftar['Citra Lestari Contoh']], kirim: false);
    }
}
