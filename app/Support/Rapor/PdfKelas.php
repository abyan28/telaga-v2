<?php

namespace App\Support\Rapor;

use App\Enums\Rapor\JenisRapor;
use App\Support\Cetak\KeadaanBerkas;

/**
 * Keadaan PDF rapor satu kelas pada satu semester (arsi 6, PDF rapor; spec 7.5). Selain keadaan dan kemajuan umum,
 * hasilnya menyertakan `jumlah` rapor di berkas dan berapa di antaranya `pratinjau`.
 */
class PdfKelas extends KeadaanBerkas
{
    /** Folder berkas di disk privat. */
    public const FOLDER = 'rapor-kelas';

    /**
     * Folder berkas di disk privat.
     */
    public function folder(): string
    {
        return self::FOLDER;
    }

    /**
     * Keadaan PDF satu kelas, atau null jika tidak ada.
     *
     * @return array{status: string, token: string, pada: string, berkas: string|null, kerjakan: int, total: int, tambahan: array<string, mixed>, jumlah: int, pratinjau: int}|null
     */
    public function keadaan(int $kelasId, int $semesterId, JenisRapor $jenis = JenisRapor::Utama): ?array
    {
        $keadaan = $this->baca(self::kunci($kelasId, $semesterId, $jenis));

        return $keadaan === null ? null : [
            ...$keadaan,
            'jumlah' => (int) ($keadaan['tambahan']['jumlah'] ?? 0),
            'pratinjau' => (int) ($keadaan['tambahan']['pratinjau'] ?? 0),
        ];
    }

    /**
     * Apakah PDF kelas itu sedang dibuat.
     */
    public function sedangDibuat(int $kelasId, int $semesterId, JenisRapor $jenis = JenisRapor::Utama): bool
    {
        return $this->berjalan(self::kunci($kelasId, $semesterId, $jenis));
    }

    /**
     * Mencatat permintaan baru.
     */
    public function antre(int $kelasId, int $semesterId, string $token, JenisRapor $jenis = JenisRapor::Utama, int $total = 0): void
    {
        $this->mulai(self::kunci($kelasId, $semesterId, $jenis), $token, $total);
    }

    /**
     * Mencatat berkas yang sudah siap. Mengembalikan false jika permintaannya sudah diganti yang baru.
     */
    public function selesai(int $kelasId, int $semesterId, string $token, string $berkas, int $jumlah, int $pratinjau, JenisRapor $jenis = JenisRapor::Utama): bool
    {
        return $this->rampung(self::kunci($kelasId, $semesterId, $jenis), $token, $berkas, ['jumlah' => $jumlah, 'pratinjau' => $pratinjau]);
    }

    /**
     * Mencatat bahwa pembuatan PDF gagal.
     */
    public function gagal(int $kelasId, int $semesterId, string $token, JenisRapor $jenis = JenisRapor::Utama): void
    {
        $this->batal(self::kunci($kelasId, $semesterId, $jenis), $token);
    }

    /**
     * Kunci keadaan satu kelas, semester, dan jenis rapor.
     */
    public static function kunci(int $kelasId, int $semesterId, JenisRapor $jenis = JenisRapor::Utama): string
    {
        return "{$kelasId}:{$semesterId}:{$jenis->value}";
    }
}
