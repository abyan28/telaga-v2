<?php

namespace App\Notifications\Kesiswaan;

use App\Filament\Resources\Kesiswaan\TahunAjaran\TahunAjaranResource;
use App\Notifications\Sistem\NotifikasiSistem;

/**
 * Pengingat untuk Operator: tahun ajaran berikutnya belum diaktifkan (alur 4 dan 12, spec 2.6 Keputusan 4).
 * Dikirim 14 hari sebelum tanggal mulainya, lalu setiap hari setelah tanggal mulainya lewat. Tanpa email.
 */
class AktivasiTahunAjaranBelum extends NotifikasiSistem
{
    public function __construct(
        public int $tahunAjaranId,
        public string $namaTahun,
        public string $tanggalMulai,
        public bool $sudahLewat,
    ) {
        parent::__construct();
    }

    /**
     * Nama jenis notifikasi.
     */
    public static function labelJenis(): string
    {
        return 'Pengingat aktivasi tahun ajaran';
    }

    /**
     * Judul di lonceng.
     */
    public function judul(): string
    {
        return "Tahun ajaran {$this->namaTahun} belum diaktifkan";
    }

    /**
     * Kapan tahun itu mulai dan apa yang perlu dilakukan.
     */
    public function pesan(): string
    {
        $mulai = $this->sudahLewat
            ? "Tahun ajaran {$this->namaTahun} sudah mulai {$this->tanggalMulai} tetapi belum diaktifkan."
            : "Tahun ajaran {$this->namaTahun} mulai {$this->tanggalMulai}.";

        return "{$mulai} Atur kenaikan kelas, lalu aktifkan di halaman Tahun Ajaran.";
    }

    /**
     * Halaman Tahun Ajaran, tempat tombol Aktifkan.
     */
    public function url(): ?string
    {
        return TahunAjaranResource::getUrl('index', isAbsolute: false);
    }
}
