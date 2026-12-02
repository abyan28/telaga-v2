<?php

namespace App\Support;

use App\Models\Sistem\Akun;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\SendQueuedNotifications;
use Throwable;

/**
 * Membaca isi pekerjaan antrean yang mengirim notifikasi (email): penerima dan jenisnya.
 * Dipakai daftar email gagal dan notifikasi untuk Admin. Isi yang rusak, atau yang akunnya sudah
 * tidak ada, menghasilkan teks "(tidak terbaca)" dan tidak pernah melempar galat.
 */
class PekerjaanEmail
{
    /** Teks yang tampil jika isi pekerjaan tidak dapat dibaca. */
    public const TIDAK_TERBACA = '(tidak terbaca)';

    private function __construct(private readonly ?SendQueuedNotifications $isi) {}

    /**
     * Membaca pekerjaan dari payload JSON antrean.
     */
    public static function dariPayload(string $payload): self
    {
        try {
            $perintah = json_decode($payload, true)['data']['command'] ?? null;
            $objek = is_string($perintah) ? unserialize($perintah) : null;
        } catch (Throwable) {
            $objek = null;
        }

        return new self($objek instanceof SendQueuedNotifications ? $objek : null);
    }

    /**
     * Payload ini adalah pengiriman notifikasi lewat email, bukan pekerjaan lain.
     */
    public static function adalahEmail(string $payload): bool
    {
        return str_contains($payload, 'SendQueuedNotifications');
    }

    /**
     * Penerima email: nama dan alamat untuk akun, alamat saja untuk penerima tanpa akun (misalnya email baru
     * pada ganti email).
     */
    public function penerima(): string
    {
        if ($this->isi === null) {
            return self::TIDAK_TERBACA;
        }

        $daftar = [];

        foreach ($this->isi->notifiables as $penerima) {
            if ($penerima instanceof AnonymousNotifiable) {
                $daftar[] = (string) ($penerima->routes['mail'] ?? self::TIDAK_TERBACA);
            } elseif ($penerima instanceof Akun) {
                $daftar[] = "{$penerima->nama} <{$penerima->email}>";
            } else {
                $daftar[] = self::TIDAK_TERBACA;
            }
        }

        return $daftar === [] ? self::TIDAK_TERBACA : implode(', ', $daftar);
    }

    /**
     * Jenis email, dari `labelJenis()` kelas notifikasinya, atau nama kelasnya jika tidak ada.
     */
    public function jenis(): string
    {
        if ($this->isi === null) {
            return self::TIDAK_TERBACA;
        }

        $kelas = $this->isi->notification::class;

        return method_exists($kelas, 'labelJenis') ? $kelas::labelJenis() : class_basename($kelas);
    }

    /**
     * Saluran yang dikerjakan pekerjaan ini, misalnya ['mail']. Kosong jika tidak terbaca.
     *
     * @return list<string>
     */
    public function saluran(): array
    {
        return array_values($this->isi->channels ?? []);
    }
}
