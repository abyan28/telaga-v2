<?php

namespace App\Notifications\Sistem;

use App\Notifications\Sistem\Concerns\EmailMassal;
use App\Support\Pengaturan;
use Filament\Actions\Action;
use Filament\Notifications\Notification as NotifikasiFilament;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Dasar semua notifikasi di sistem (alur 12, arsi 3). Satu kelas mengirim ke dua saluran:
 * `database` selalu dan disimpan langsung tanpa menunggu antrean, dan `mail` hanya untuk kejadian yang
 * juga dikirimi email, lewat antrean massal dengan jatah harian. Penerimanya selalu akun.
 *
 * Turunan mengisi judul, pesan, alamat tujuan, dan jenis, lalu mengirimnya, misalnya
 * `Notification::send($penerima, new TagihanBaru($tagihan))`. Kejadian yang berkolom Email "Ya" di alur 12
 * mengisi `punyaEmail()` dengan true.
 */
abstract class NotifikasiSistem extends Notification implements ShouldQueue
{
    use EmailMassal;
    use Queueable;

    public function __construct()
    {
        $this->sebagaiEmailMassal();
    }

    /**
     * Judul singkat yang tampil di lonceng dan subjek email.
     */
    abstract public function judul(): string;

    /**
     * Kalimat penjelasan yang tampil di lonceng dan isi email.
     */
    abstract public function pesan(): string;

    /**
     * Rincian untuk kotak di email (label di kiri, nilai di kanan), misalnya anak, nominal, dan jatuh tempo.
     * Kosong berarti email tidak memakai kotak rincian dan memuat seluruh `pesan()` sebagai kalimat (Task 14.29).
     *
     * @return array<string, string>
     */
    public function rincian(): array
    {
        return [];
    }

    /**
     * Kalimat pengantar di email. Bawaannya `pesan()`; turunan yang punya rincian menggantinya dengan kalimat pendek
     * agar data tidak tampil dua kali.
     */
    public function pengantarEmail(): string
    {
        return $this->pesan();
    }

    /**
     * Teks isian pengguna (alasan, catatan) sebagai kalimat utuh: diberi titik jika belum berakhir dengan tanda baca,
     * agar tidak menyambung dengan kalimat berikutnya.
     */
    protected static function kalimat(?string $teks): string
    {
        $teks = trim((string) $teks);

        return $teks === '' || preg_match('/[.!?]$/u', $teks) === 1 ? $teks : "{$teks}.";
    }

    /**
     * Alamat halaman tujuan di situs ini, atau null jika notifikasi hanya memberi kabar.
     * Halaman tujuan tetap memeriksa izin pembukanya (alur 12).
     */
    public function url(): ?string
    {
        return null;
    }

    /**
     * Nama jenis notifikasi untuk daftar email gagal. Turunan boleh menggantinya.
     */
    public static function labelJenis(): string
    {
        return class_basename(static::class);
    }

    /**
     * Apakah kejadian ini juga dikirimi email (kolom Email di tabel kejadian alur 12).
     */
    public function punyaEmail(): bool
    {
        return false;
    }

    /**
     * Saluran: `database` selalu, `mail` jika kejadiannya beremail.
     *
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return $this->punyaEmail() ? ['database', 'mail'] : ['database'];
    }

    /**
     * Notifikasi di sistem disimpan langsung (koneksi sync), sedangkan email masuk antrean.
     *
     * @return array<string, string>
     */
    public function viaConnections(): array
    {
        return ['database' => 'sync'];
    }

    /**
     * Isi notifikasi di sistem. Susunannya mengikuti notifikasi database Filament (docs/database.md),
     * ditambah kunci `url` yang dibaca portal wali.
     *
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        $url = $this->url();
        $notifikasi = NotifikasiFilament::make()->title($this->judul())->body($this->pesan());

        if ($url !== null) {
            $notifikasi->actions([Action::make('buka')->label('Buka')->url($url)->markAsRead()]);
        }

        return [...$notifikasi->getDatabaseMessage(), 'url' => $url];
    }

    /**
     * Isi email: sapaan, judul sebagai subjek, pesan sebagai isi, kotak rincian bila ada, dan tombol ke halaman tujuan.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $nama = app(Pengaturan::class)->namaAplikasi();
        $penerima = trim((string) ($notifiable->nama ?? ''));
        $surat = (new MailMessage)
            ->subject($this->judul())
            ->greeting($penerima === '' ? "Assalamu'alaikum" : "Assalamu'alaikum, {$penerima}")
            ->line($this->pengantarEmail());
        $surat->viewData['rincian'] = $this->rincian();

        if ($this->url() !== null) {
            $surat->action('Buka', url($this->url()));
        }

        return $surat->salutation("Salam, {$nama}");
    }
}
