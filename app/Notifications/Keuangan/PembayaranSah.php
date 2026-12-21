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
     * Rincian di email: jumlah, tanggal, nomor kuitansi (bila ada), tagihan yang dibayar, dan sisa tunggakan.
     *
     * @return array<string, string>
     */
    public function rincian(): array
    {
        return array_filter([
            'Jumlah' => $this->jumlah,
            'Sumber' => $this->dariTabungan ? 'Tabungan' : null,
            'Tanggal' => $this->tanggal,
            'Nomor Kuitansi' => $this->nomorKuitansi,
            'Untuk' => implode(', ', $this->rincian),
            'Sisa Tunggakan' => $this->sisaTunggakan,
        ], fn (?string $nilai): bool => $nilai !== null && $nilai !== '');
    }

    /**
     * Kalimat pengantar email, karena datanya sudah ada di kotak rincian.
     */
    public function pengantarEmail(): string
    {
        return 'Pembayaran Anda sudah kami terima dan dinyatakan Sah. Rinciannya ada di bawah ini.';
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
