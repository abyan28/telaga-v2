<?php

namespace App\Actions\Sistem;

use App\Enums\Sistem\AksiLog;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Menambah satu baris ke log aktivitas (alur 2). Dipakai semua modul.
 * Panggil di dalam transaksi action pemanggilnya, agar log ikut dibatalkan jika tindakannya gagal.
 */
class CatatLog
{
    /** Bagian nama kolom yang isinya tidak pernah masuk log (alur 2, Yang tidak dicatat). */
    private const KOLOM_RAHASIA = ['password', 'kata_sandi', 'remember_token', 'token', 'secret'];

    /**
     * Mencatat satu tindakan.
     *
     * @param  AksiLog|string  $aksi  kode aksi, misalnya AksiLog::Ubah atau 'pembayaran.verifikasi'
     * @param  string  $keterangan  kalimat tanpa nama pelaku, misalnya "mengubah nominal tagihan SPP Budi"
     * @param  Model|null  $subjek  data yang terkena
     * @param  array<string, mixed>|null  $nilaiLama  kolom yang berubah, sebelum diubah
     * @param  array<string, mixed>|null  $nilaiBaru  kolom yang berubah, sesudah diubah
     * @param  array<string, mixed>|null  $dataTambahan  misalnya identitas yang diketik pada login gagal
     * @param  Akun|null  $pelaku  diambil dari akun yang sedang masuk jika kosong
     * @param  string|null  $kodeKelompok  UUID yang sama untuk satu tindakan massal
     */
    public function handle(
        AksiLog|string $aksi,
        string $keterangan,
        ?Model $subjek = null,
        ?array $nilaiLama = null,
        ?array $nilaiBaru = null,
        ?array $dataTambahan = null,
        ?Akun $pelaku = null,
        ?string $kodeKelompok = null,
    ): LogAktivitas {
        $masuk = Auth::guard('web')->user();
        $pelaku ??= $masuk instanceof Akun ? $masuk : null;
        $permintaan = request();

        return LogAktivitas::create([
            'akun_id' => $pelaku?->id,
            'aksi' => $aksi instanceof AksiLog ? $aksi->value : $aksi,
            'subjek_tipe' => $subjek?->getTable(),
            'subjek_id' => $subjek?->getKey(),
            'keterangan' => $keterangan,
            'nilai_lama' => $nilaiLama === null ? null : $this->bersihkan($nilaiLama),
            'nilai_baru' => $nilaiBaru === null ? null : $this->bersihkan($nilaiBaru),
            'data_tambahan' => $dataTambahan === null ? null : $this->bersihkan($dataTambahan),
            'kode_kelompok' => $kodeKelompok,
            'ip' => $permintaan->ip(),
            'user_agent' => $permintaan->userAgent() === null ? null : Str::limit($permintaan->userAgent(), 255, ''),
        ]);
    }

    /**
     * Mengambil hanya kolom yang berbeda dari dua keadaan data, sebagai pasangan nilai lama dan nilai baru.
     * Kolom rahasia diabaikan. Kolom yang hanya ada di salah satu sisi dianggap berubah.
     *
     * @param  array<string, mixed>  $lama
     * @param  array<string, mixed>  $baru
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}
     */
    public function bandingkan(array $lama, array $baru): array
    {
        $lama = $this->bersihkan($lama);
        $baru = $this->bersihkan($baru);
        $nilaiLama = [];
        $nilaiBaru = [];

        foreach (array_unique([...array_keys($lama), ...array_keys($baru)]) as $kolom) {
            $beda = ($lama[$kolom] ?? null) !== ($baru[$kolom] ?? null)
                || array_key_exists($kolom, $lama) !== array_key_exists($kolom, $baru);

            if ($beda) {
                $nilaiLama[$kolom] = $lama[$kolom] ?? null;
                $nilaiBaru[$kolom] = $baru[$kolom] ?? null;
            }
        }

        return [$nilaiLama, $nilaiBaru];
    }

    /**
     * Membuang kolom rahasia di semua tingkat. Nama kolom diperiksa tanpa membedakan huruf besar dan kecil,
     * dan cukup mengandung salah satu kata rahasia (misalnya kata_sandi_lama, token_hash).
     *
     * @param  array<array-key, mixed>  $data
     * @return array<array-key, mixed>
     */
    private function bersihkan(array $data): array
    {
        $hasil = [];

        foreach ($data as $kunci => $nilai) {
            if (is_string($kunci) && Str::contains(Str::lower($kunci), self::KOLOM_RAHASIA)) {
                continue;
            }

            $hasil[$kunci] = is_array($nilai) ? $this->bersihkan($nilai) : $nilai;
        }

        return $hasil;
    }
}
