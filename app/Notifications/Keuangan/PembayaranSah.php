<?php

namespace App\Notifications\Keuangan;

use App\Notifications\Sistem\NotifikasiSistem;

/**
 * Kabar pembayaran Sah untuk wali (alur 6 Email ke wali, alur 12), termasuk pembayaran dari tabungan.
 * Berisi rincian pembayaran dan sisa tunggakan. Dikirimi email.
 */
class PembayaranSah extends NotifikasiSistem
{
    /**
     * @param  list<string>  $rincian  tagihan yang dibayar beserta bagiannya, sudah ditulis rupiah
     */
    public function __construct(
        public string $jumlah,
        public string $tanggal,
        public ?string $nomorKuitansi,
        public array $rincian,
        public string $sisaTunggakan,
        public bool $dariTabungan = false,
    ) {
        parent::__construct();
    }

    /**
     * Nama jenis notifikasi untuk daftar email gagal.
     */
    public static function labelJenis(): string
    {
        return 'Pembayaran sah';
    }

    /**
     * Judul di lonceng dan subjek email.
     */
    public function judul(): string
    {
        return "Pembayaran {$this->jumlah} sudah diterima";
    }

    /**
     * Rincian pembayaran, nomor kuitansi, dan sisa tunggakan.
     */
    public function pesan(): string
    {
        $sumber = $this->dariTabungan ? 'dari tabungan ' : '';
        $kuitansi = $this->nomorKuitansi === null ? '' : " Nomor kuitansi {$this->nomorKuitansi}.";

        return "Pembayaran {$sumber}sebesar {$this->jumlah} tanggal {$this->tanggal} sudah Sah untuk ".implode(', ', $this->rincian).".{$kuitansi} Sisa tunggakan: {$this->sisaTunggakan}.";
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
