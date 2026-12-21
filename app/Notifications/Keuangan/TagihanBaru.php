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
     * Rincian di email: nama tagihan, setiap anak beserta nominalnya, dan jatuh tempo.
     *
     * @return array<string, string>
     */
    public function rincian(): array
    {
        $baris = ['Tagihan' => $this->namaTagihan];

        foreach ($this->anak as $satu) {
            $baris[$satu['nama']] = $satu['nominal'];
        }

        return [...$baris, 'Jatuh Tempo' => $this->jatuhTempo];
    }

    /**
     * Kalimat pengantar email, karena datanya sudah ada di kotak rincian.
     */
    public function pengantarEmail(): string
    {
        return 'Tagihan baru sudah terbit. Rinciannya ada di bawah ini.';
    }

    /**
     * Halaman Tagihan portal wali (spec 3.9).
     */
    public function url(): ?string
    {
        return route('portal.tagihan', absolute: false);
    }

    /**
     * Kejadian ini juga dikirimi email (alur 12).
     */
    public function punyaEmail(): bool
    {
        return true;
    }
}
