<?php

namespace App\Support\Sistem;

use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;
use App\Models\Sistem\Peran;
use Illuminate\Validation\ValidationException;

/**
 * Cek email langsung di form akun (Task 14.13, keputusan 133): mencari akun yang sudah memakai email yang diketik dan
 * menyusun kotak keterangannya. Dipakai Tambah Akun Wali, Tautkan Akun Wali di profil murid, dan Tambah Akun staf.
 * Server memeriksa ulang saat simpan lewat `pastikanSesuai()`, agar email yang baru saja dipakai akun lain ditolak.
 */
class EmailAkun
{
    /**
     * Apakah email berformat `nama@domain.tld`. Email yang belum berformat benar tidak dicek ke database.
     */
    public static function formatBenar(?string $email): bool
    {
        $email = trim((string) $email);

        return preg_match('/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/', $email) === 1 && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Akun yang memakai email ini, beserta peran dan anaknya, atau null bila belum dipakai atau formatnya belum benar.
     * Disimpan selama satu permintaan, karena beberapa bagian form membacanya sekaligus.
     */
    public static function cari(?string $email): ?Akun
    {
        $email = mb_strtolower(trim((string) $email));

        if (! self::formatBenar($email)) {
            return null;
        }

        return once(fn (): ?Akun => Akun::query()->with(['peran', 'anak'])->where('email', $email)->first());
    }

    /**
     * Apakah akun lama boleh dipakai: akun yang dinonaktifkan sekolah tidak.
     */
    public static function dapatDipakai(Akun $akun): bool
    {
        return ! ($akun->status === Akun::STATUS_NONAKTIF && $akun->nonaktif_karena === Akun::NONAKTIF_MANUAL);
    }

    /**
     * Isi kotak keterangan, misalnya "Email ini sudah dipakai akun Rina Marlina · Aktif · wali dari Aisyah".
     */
    public static function keterangan(Akun $akun): string
    {
        $bagian = ['Email ini sudah dipakai akun '.$akun->nama, self::labelStatus($akun)];
        $peranStaf = $akun->peran->reject(fn (Peran $peran): bool => $peran->adalahWali())->pluck('nama')->sort()->values();

        if ($peranStaf->isNotEmpty()) {
            $bagian[] = $peranStaf->implode(', ');
        }

        if ($akun->anak->isNotEmpty()) {
            $bagian[] = 'wali dari '.$akun->anak->sortBy('nama_lengkap')->pluck('nama_lengkap')->implode(', ');
        }

        return implode(' · ', $bagian);
    }

    /**
     * Pemeriksaan ulang saat simpan: akun yang ditemukan sekarang harus sama dengan akun yang ditampilkan form
     * (`$akunLamaId`, null bila form menampilkan email yang belum dipakai). Jika berbeda, simpan ditolak dengan pesan,
     * bukan ditautkan diam-diam.
     *
     * @throws ValidationException
     */
    public static function pastikanSesuai(?Akun $ditemukan, ?int $akunLamaId): void
    {
        if ($ditemukan?->id === $akunLamaId) {
            return;
        }

        throw ValidationException::withMessages(['email' => $ditemukan !== null
            ? "Email ini sudah dipakai akun {$ditemukan->nama}."
            : 'Akun yang ditampilkan untuk email ini sudah berubah. Periksa lagi isiannya, lalu simpan lagi.']);
    }

    /**
     * Nama status akun: Aktif, Belum aktif, atau Nonaktif menurut penyebabnya.
     */
    public static function labelStatus(Akun $akun): string
    {
        return match (true) {
            $akun->status === Akun::STATUS_AKTIF => 'Aktif',
            $akun->status === Akun::STATUS_BELUM_AKTIF => 'Belum aktif',
            $akun->nonaktifOtomatis() => 'Nonaktif (otomatis)',
            default => 'Nonaktif (manual)',
        };
    }

    /**
     * Saran saudara (keputusan 137): saudara murid terpilih yang Nomor KK-nya sama dan sudah tertaut ke akun wali.
     * Satu kueri. Hasilnya saudara pertama menurut nama, beserta akunnya, atau null.
     *
     * @param  list<int>  $idMurid
     * @return array{saudara: Murid, akun: Akun}|null
     */
    public static function saranSaudara(array $idMurid): ?array
    {
        if ($idMurid === []) {
            return null;
        }

        $saudara = Murid::query()
            ->with('wali')
            ->whereIn('no_kk', Murid::query()->whereKey($idMurid)->whereNotNull('no_kk')->where('no_kk', '!=', '')->select('no_kk'))
            ->whereKeyNot($idMurid)
            ->whereHas('wali')
            ->orderBy('nama_lengkap')
            ->first();

        $akun = $saudara?->wali->first();

        return $saudara === null || $akun === null ? null : ['saudara' => $saudara, 'akun' => $akun];
    }
}
