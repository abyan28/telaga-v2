<?php

namespace App\Notifications\Keuangan;

use App\Notifications\Sistem\NotifikasiSistem;

/**
 * Kabar bukti transfer Ditolak untuk wali (alur 6 Email ke wali, alur 12), beserta alasan dan sisa tunggakan.
 * Dikirimi email.
 */
class PembayaranDitolak extends NotifikasiSistem
{
    /**
     * @param  list<string>  $rincian  tagihan yang hendak dibayar beserta bagiannya, sudah ditulis rupiah
     */
    public function __construct(
        public string $jumlah,
        public string $tanggal,
        public array $rincian,
        public string $alasan,
        public string $sisaTunggakan,
    ) {
        parent::__construct();
    }

    /**
     * Nama jenis notifikasi untuk daftar email gagal.
     */
    public static function labelJenis(): string
    {
        return 'Pembayaran ditolak';
    }

    /**
     * Judul di lonceng dan subjek email.
     */
    public function judul(): string
    {
        return "Bukti pembayaran {$this->jumlah} ditolak";
    }

    /**
     * Rincian bukti, alasan penolakan, dan sisa tunggakan.
     */
    public function pesan(): string
    {
        return "Bukti transfer sebesar {$this->jumlah} tanggal {$this->tanggal} untuk ".implode(', ', $this->rincian).' ditolak. Alasan: '.self::kalimat($this->alasan)." Sisa tunggakan: {$this->sisaTunggakan}.";
    }

    /**
     * Rincian di email: jumlah, tanggal, tagihan yang hendak dibayar, alasan penolakan, dan sisa tunggakan.
     *
     * @return array<string, string>
     */
    public function rincian(): array
    {
        return [
            'Jumlah' => $this->jumlah,
            'Tanggal' => $this->tanggal,
            'Untuk' => implode(', ', $this->rincian),
            'Alasan' => self::kalimat($this->alasan),
            'Sisa Tunggakan' => $this->sisaTunggakan,
        ];
    }

    /**
     * Kalimat pengantar email, karena datanya sudah ada di kotak rincian.
     */
    public function pengantarEmail(): string
    {
        return 'Bukti transfer Anda belum dapat kami terima. Rinciannya ada di bawah ini.';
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
