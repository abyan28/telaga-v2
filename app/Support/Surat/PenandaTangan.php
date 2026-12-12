<?php

namespace App\Support\Surat;

use App\Enums\Sistem\KunciPengaturan;
use App\Models\Sistem\Akun;
use App\Support\Pengaturan;

/**
 * Penanda tangan surat (alur 11): akun Kepala RA yang dipilih di pengaturan, dengan NUPTK dari data pegawainya dan
 * jabatan dari pengaturan Jabatan Penanda Tangan.
 *
 * @phpstan-type Penanda array{id: int, nama: string, jabatan: string, nuptk?: string}
 */
class PenandaTangan
{
    public const JABATAN_BAWAAN = 'Kepala RA';

    public function __construct(private Pengaturan $pengaturan) {}

    /**
     * Penanda tangan menurut pengaturan sekarang, atau null jika belum dipilih.
     *
     * @return Penanda|null
     */
    public function sekarang(): ?array
    {
        $id = $this->pengaturan->ambil(KunciPengaturan::AkunPenandaTanganId);
        $akun = $id === null ? null : Akun::query()->with('pegawai')->find((int) $id);

        if ($akun === null) {
            return null;
        }

        return [
            'id' => $akun->id,
            'nama' => $akun->nama,
            'jabatan' => trim((string) $this->pengaturan->ambil(KunciPengaturan::JabatanPenandaSurat)) ?: self::JABATAN_BAWAAN,
            'nuptk' => $akun->pegawai?->nuptk ?: '-',
        ];
    }
}
