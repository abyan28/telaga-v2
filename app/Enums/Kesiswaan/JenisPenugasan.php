<?php

namespace App\Enums\Kesiswaan;

/**
 * Jenis penugasan guru di satu kelas (alur 4): satu wali kelas, dan guru pendamping yang boleh lebih dari satu.
 */
enum JenisPenugasan: string
{
    case WaliKelas = 'wali_kelas';
    case GuruPendamping = 'guru_pendamping';

    /**
     * Nama yang tampil di halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::WaliKelas => 'Wali kelas',
            self::GuruPendamping => 'Guru pendamping',
        };
    }
}
