<?php

namespace App\Listeners\Sistem;

use App\Notifications\Sistem\EmailTetapGagal;
use App\Support\PekerjaanEmail;
use App\Support\PenerimaNotifikasi;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Facades\Notification;
use Throwable;

/**
 * Memberi tahu semua Admin saat sebuah email tetap gagal setelah dicoba ulang (alur 12, arsi 3).
 * Hanya pengiriman email (saluran mail) yang dihitung: notifikasi di sistem berjalan langsung dan
 * pekerjaan lain tidak ada hubungannya dengan email. Listener ini tidak pernah melempar galat,
 * agar pekerja antrean tidak ikut terganggu. Ditemukan otomatis oleh Laravel dari tipe parameter `handle`.
 */
class NotifikasiEmailTetapGagal
{
    public function __construct(private PenerimaNotifikasi $penerima) {}

    /**
     * Pekerjaan gagal untuk terakhir kalinya.
     */
    public function handle(JobFailed $event): void
    {
        try {
            $payload = json_encode($event->job->payload());

            if ($payload === false || ! PekerjaanEmail::adalahEmail($payload)) {
                return;
            }

            $pekerjaan = PekerjaanEmail::dariPayload($payload);

            if (! in_array('mail', $pekerjaan->saluran(), true)) {
                return;
            }

            Notification::send(
                $this->penerima->admin(),
                new EmailTetapGagal($pekerjaan->jenis(), $pekerjaan->penerima()),
            );
        } catch (Throwable $galat) {
            report($galat);
        }
    }
}
