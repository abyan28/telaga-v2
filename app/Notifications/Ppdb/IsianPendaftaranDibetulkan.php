<?php

namespace App\Notifications\Ppdb;

use App\Notifications\Sistem\NotifikasiSistem;

/**
 * Kabar untuk calon wali bahwa Operator membetulkan isian formulir pendaftaran anaknya (alur 5, Operator membetulkan
 * isian pendaftaran). Hanya memuat alasan dan nama isian yang berubah, tanpa nilainya. Tidak dikirimi email.
 */
class IsianPendaftaranDibetulkan extends NotifikasiSistem
{
    /**
     * @param  list<string>  $isian  nama isian yang berubah, misalnya "NIK anak"
     */
    public function __construct(
        public string $slugPendaftaran,
        public string $namaAnak,
        public string $alasan,
        public array $isian = [],
    ) {
        parent::__construct();
    }

    /**
     * Nama jenis notifikasi untuk daftar email gagal.
     */
    public static function labelJenis(): string
    {
        return 'Isian pendaftaran PPDB dibetulkan';
    }

    /**
     * Judul di lonceng.
     */
    public function judul(): string
    {
        return "Sekolah membetulkan isian pendaftaran {$this->namaAnak}";
    }

    /**
     * Penjelasan singkat: isian yang dibetulkan dan alasannya.
     */
    public function pesan(): string
    {
        $isian = $this->isian === [] ? '' : ' Isian yang dibetulkan: '.implode(', ', $this->isian).'.';

        return "Petugas sekolah membetulkan isian formulir pendaftaran {$this->namaAnak}.{$isian} Alasan: ".self::kalimat($this->alasan).' Periksa kembali isian di rincian pendaftaran.';
    }

    /**
     * Rincian pendaftaran itu di menu Pendaftaran portal.
     */
    public function url(): ?string
    {
        return route('portal.pendaftaran.rincian', ['pendaftaran' => $this->slugPendaftaran], absolute: false);
    }
}
