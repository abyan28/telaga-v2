<?php

namespace App\Notifications\Sistem\Concerns;

/**
 * Email penting: tautan aktivasi, aktivasi ulang, atur ulang kata sandi, dan konfirmasi ganti email.
 * Masuk antrean `penting`, yang dikerjakan lebih dulu dan tidak dibatasi jatah harian (arsi 3).
 * Gagal dicoba ulang tiga kali dengan jeda 1 menit, 10 menit, lalu 1 jam.
 */
trait EmailPenting
{
    /** Jumlah percobaan sebelum email dianggap gagal. */
    public int $tries = 3;

    /**
     * Mengatur antrean `penting` dan mengirim setelah transaksi database selesai.
     * Dipanggil di konstruktor notifikasi.
     */
    protected function sebagaiEmailPenting(): void
    {
        $this->onQueue('penting');
        $this->afterCommit();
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
