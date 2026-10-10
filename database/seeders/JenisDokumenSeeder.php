<?php

namespace Database\Seeders;

use App\Models\JenisDokumen;
use Illuminate\Database\Seeder;

class JenisDokumenSeeder extends Seeder
{
    /**
     * @return array<string, array{0: string, 1: string}> kode => [nama, kategori berkas]
     */
    public static function bawaan(): array
    {
        return [
            'kartu_keluarga' => ['Kartu Keluarga', 'dokumen'],
            'akta_kelahiran' => ['Akta Kelahiran', 'dokumen'],
            'bukti_pembayaran' => ['Bukti Pembayaran', 'dokumen'],
            'dokumen_pegawai' => ['Dokumen Pegawai', 'dokumen'],
            'foto_profil' => ['Foto Profil', 'gambar'],
            'foto_kegiatan' => ['Foto Kegiatan', 'gambar'],
            'tanda_tangan' => ['Gambar Tanda Tangan', 'gambar'],
        ];
    }

    public function run(): void
    {
        foreach (self::bawaan() as $kode => [$nama, $kategori]) {
            JenisDokumen::query()->firstOrCreate(['kode' => $kode], ['nama' => $nama, 'kategori_berkas' => $kategori, 'aktif' => true]);
        }
    }
}
