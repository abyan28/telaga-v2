<?php

namespace App\Support;

use App\Enums\Sistem\KunciPengaturan;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Jatah email antrean massal per hari (arsi 3, Antrean). Email yang melebihi batas harian tidak
 * dibuang, tetapi dijadwalkan ke hari berikutnya yang masih punya jatah. Sisa kuota harian penyedia
 * (200 email) memang disediakan untuk email penting, sehingga email penting tidak dihitung di sini.
 */
class JatahEmailMassal
{
    /** Paling jauh berapa hari ke depan jatah dicari. Lebih dari ini dianggap salah pakai. */
    private const HARI_MAKSIMAL = 366;

    public function __construct(private Pengaturan $pengaturan) {}

    /**
     * Memesan satu jatah. Mengembalikan null jika email boleh dikirim sekarang, atau waktu
     * (pukul 00.05 pada hari yang masih punya jatah) jika jatah hari ini sudah habis.
     * Jatah dipesan saat email diantrekan, jadi pengiriman yang gagal tetap menghitung.
     */
    public function ambil(): ?Carbon
    {
        $batas = (int) $this->pengaturan->ambil(KunciPengaturan::BatasEmailMassalHarian);
        $hari = now()->startOfDay();

        for ($selisih = 0; $selisih <= self::HARI_MAKSIMAL; $selisih++) {
            $tanggal = $hari->copy()->addDays($selisih);

            if ($this->pesan($tanggal, $selisih) <= $batas) {
                return $selisih === 0 ? null : $tanggal->setTime(0, 5);
            }

            // Hari ini sudah penuh: pesanan tadi dikembalikan agar penghitung tidak melebihi batas.
            Cache::decrement($this->kunci($tanggal));
        }

        // Tidak mungkin tercapai dengan batas yang wajar. Email tetap diantrekan di ujung rentang.
        return $hari->copy()->addDays(self::HARI_MAKSIMAL)->setTime(0, 5);
    }

    /**
     * Jumlah jatah yang sudah dipesan pada satu hari.
     */
    public function terpakai(?Carbon $hari = null): int
    {
        return (int) Cache::get($this->kunci($hari ?? now()), 0);
    }

    /**
     * Menaikkan penghitung satu hari dengan aman terhadap permintaan bersamaan, dan mengembalikan hasilnya.
     * Penghitung disimpan sampai dua hari setelah harinya lewat.
     */
    private function pesan(Carbon $hari, int $selisih): int
    {
        $kunci = $this->kunci($hari);

        Cache::add($kunci, 0, now()->addDays($selisih + 2));

        return (int) Cache::increment($kunci);
    }

    /**
     * Kunci cache penghitung untuk satu tanggal.
     */
    private function kunci(Carbon $hari): string
    {
        return 'email_massal:'.$hari->toDateString();
    }
}
