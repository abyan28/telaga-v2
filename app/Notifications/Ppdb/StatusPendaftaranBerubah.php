<?php

namespace App\Notifications\Ppdb;

use App\Notifications\Sistem\NotifikasiSistem;

/**
 * Kabar perubahan status pendaftaran PPDB untuk calon wali (alur 5 Email ke wali, alur 12): perlu perbaikan, masuk
 * daftar tunggu, dipilih dari daftar tunggu, diterima, ditolak, dibatalkan, atau keputusannya diubah. Dikirimi email.
 */
class StatusPendaftaranBerubah extends NotifikasiSistem
{
    public const PERLU_PERBAIKAN = 'perlu_perbaikan';

    public const DAFTAR_TUNGGU = 'daftar_tunggu';

    public const DIPILIH = 'dipilih';

    public const DITERIMA = 'diterima';

    public const DITOLAK = 'ditolak';

    public const DIBATALKAN = 'dibatalkan';

    public const KEPUTUSAN_DIUBAH = 'keputusan_diubah';

    /**
     * @param  string  $kejadian  salah satu konstanta di atas
     * @param  string|null  $catatan  catatan perbaikan, atau alasan penolakan, pembatalan, dan perubahan keputusan
     * @param  list<string>  $rincian  kalimat tambahan, misalnya tagihan yang harus dibayar
     */
    public function __construct(
        public string $slugPendaftaran,
        public string $kejadian,
        public string $namaAnak,
        public string $periode,
        public ?string $catatan = null,
        public array $rincian = [],
    ) {
        parent::__construct();
    }

    /**
     * Nama jenis notifikasi untuk daftar email gagal.
     */
    public static function labelJenis(): string
    {
        return 'Status pendaftaran PPDB';
    }

    /**
     * Judul di lonceng dan subjek email.
     */
    public function judul(): string
    {
        return match ($this->kejadian) {
            self::PERLU_PERBAIKAN => "Pendaftaran {$this->namaAnak} perlu diperbaiki",
            self::DAFTAR_TUNGGU => "Pendaftaran {$this->namaAnak} masuk daftar tunggu",
            self::DIPILIH => "Pendaftaran {$this->namaAnak} dipilih dari daftar tunggu",
            self::DITERIMA => "Selamat, {$this->namaAnak} diterima",
            self::DITOLAK => "Pendaftaran {$this->namaAnak} ditolak",
            self::KEPUTUSAN_DIUBAH => "Keputusan pendaftaran {$this->namaAnak} diubah",
            default => "Pendaftaran {$this->namaAnak} dibatalkan",
        };
    }

    /**
     * Penjelasan kejadian, catatan atau alasannya, dan rincian tambahan.
     */
    public function pesan(): string
    {
        $kalimat = match ($this->kejadian) {
            self::PERLU_PERBAIKAN => "Sekolah meminta perbaikan pada formulir {$this->periode} untuk {$this->namaAnak}. Catatan: ".self::kalimat($this->catatan).' Perbaiki lalu kirim ulang formulirnya.',
            self::DAFTAR_TUNGGU => "Kuota {$this->periode} sudah penuh, sehingga pendaftaran {$this->namaAnak} masuk daftar tunggu. Anda dikabari lewat email dan notifikasi portal jika ada kursi kosong. Belum ada biaya yang perlu dibayar.",
            self::DIPILIH => "Ada kursi kosong di {$this->periode}, dan pendaftaran {$this->namaAnak} dipilih dari daftar tunggu. Berkasnya diperiksa setelah biaya pendaftaran dibayar.",
            self::DITERIMA => "{$this->namaAnak} diterima di {$this->periode}. Biaya penerimaan sudah ditagihkan dan boleh dicicil.",
            self::DITOLAK => "Pendaftaran {$this->namaAnak} di {$this->periode} ditolak. Alasan: ".self::kalimat($this->catatan),
            self::KEPUTUSAN_DIUBAH => "Sekolah mengubah keputusan pendaftaran {$this->namaAnak} di {$this->periode}. Alasan: ".self::kalimat($this->catatan),
            default => "Pendaftaran {$this->namaAnak} di {$this->periode} dibatalkan. Alasan: ".self::kalimat($this->catatan),
        };

        return trim($kalimat.' '.implode(' ', $this->rincian));
    }

    /**
     * Rincian pendaftaran itu di menu Pendaftaran portal (spec 4.6).
     */
    public function url(): ?string
    {
        return route('portal.pendaftaran.rincian', ['pendaftaran' => $this->slugPendaftaran], absolute: false);
    }

    /**
     * Kejadian ini juga dikirimi email (alur 12).
     */
    public function punyaEmail(): bool
    {
        return true;
    }
}
