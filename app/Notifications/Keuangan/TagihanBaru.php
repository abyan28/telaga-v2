<?php

namespace App\Notifications\Keuangan;

use App\Notifications\Sistem\NotifikasiSistem;

/**
 * Kabar tagihan baru untuk wali (alur 6 Email ke wali, alur 12). Satu notifikasi per wali per tagihan dengan
 * nama yang sama, sehingga wali dengan dua anak di satu penagihan menerima satu kabar. Dikirimi email.
 */
class TagihanBaru extends NotifikasiSistem
{
    /**
     * @param  list<array{nama: string, nominal: string}>  $anak  nama anak dan nominal yang sudah ditulis rupiah
     */
    public function __construct(
        public string $namaTagihan,
        public array $anak,
        public string $jatuhTempo,
    ) {
        parent::__construct();
    }

    /**
     * Nama jenis notifikasi untuk daftar email gagal.
     */
    public static function labelJenis(): string
    {
        return 'Tagihan baru';
    }

    /**
     * Judul di lonceng dan subjek email.
     */
    public function judul(): string
    {
        return "Tagihan baru: {$this->namaTagihan}";
    }

    /**
     * Nama tagihan, anak beserta nominalnya, dan jatuh tempo.
     */
    public function pesan(): string
    {
        $anak = implode(', ', array_map(fn (array $satu): string => "{$satu['nama']} ({$satu['nominal']})", $this->anak));

        return "Tagihan {$this->namaTagihan} untuk {$anak}, jatuh tempo {$this->jatuhTempo}.";
    }

    /**
     * Beranda portal wali. Task 3.9 menggantinya dengan halaman Tagihan portal.
     */
    public function url(): ?string
    {
        return route('portal.beranda', absolute: false);
    }

    /**
     * Kejadian ini juga dikirimi email (alur 12).
     */
    public function punyaEmail(): bool
    {
        return true;
    }
}
