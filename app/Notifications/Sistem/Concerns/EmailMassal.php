<?php

namespace App\Notifications\Sistem\Concerns;

use App\Support\JatahEmailMassal;
use DateTimeInterface;

/**
 * Email massal: semua email selain email penting, misalnya tagihan, pembayaran, dan rapor.
 * Masuk antrean `massal`. Dibatasi jatah harian (pengaturan `batas_email_massal_harian`), dan
 * yang melebihi jatah dikirim keesokan harinya (arsi 3). Percobaan ulang sama dengan email penting.
 */
trait EmailMassal
{
    /** Jumlah percobaan sebelum email dianggap gagal. */
    public int $tries = 3;

    /**
     * Mengatur antrean `massal` dan mengirim setelah transaksi database selesai.
     * Dipanggil di konstruktor notifikasi.
     */
    protected function sebagaiEmailMassal(): void
    {
        $this->onQueue('massal');
        $this->afterCommit();
    }

    /**
     * Waktu kirim untuk satu penerima: null berarti sekarang, selain itu menunggu jatah hari berikutnya.
     * Dipanggil Laravel setiap kali satu penerima diantrekan.
     */
    public function withDelay(object $notifiable, string $channel): ?DateTimeInterface
    {
        return $channel === 'mail' ? app(JatahEmailMassal::class)->ambil() : null;
    }

    /**
     * Jeda dalam detik sebelum percobaan ulang pertama, kedua, dan ketiga.
     *
     * @return list<int>
     */
    public function backoff(): array
    {
        return [60, 600, 3600];
    }
}
