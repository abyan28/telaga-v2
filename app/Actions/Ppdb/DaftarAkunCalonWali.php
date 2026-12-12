<?php

namespace App\Actions\Ppdb;

use App\Actions\Sistem\AturanIsianAkun;
use App\Actions\Sistem\CatatLog;
use App\Actions\Sistem\KirimTautanAktivasi;
use App\Actions\Sistem\KirimTautanAktivasiUlang;
use App\Actions\Sistem\UsernameAkun;
use App\Enums\Sistem\AksiLog;
use App\Models\Ppdb\PeriodePpdb;
use App\Models\Sistem\Akun;
use App\Notifications\Ppdb\AkunSudahAda;
use App\Notifications\Sistem\AkunDinonaktifkan;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Pendaftaran akun calon wali dari halaman publik PPDB (alur 3 dan 5). Satu email satu akun, dan isi emailnya
 * mengikuti keadaan email itu. Layar hanya memberi tahu bila email itu sudah punya akun Aktif.
 */
class DaftarAkunCalonWali
{
    public function __construct(
        private CatatLog $catat,
        private KirimTautanAktivasi $kirimAktivasi,
        private KirimTautanAktivasiUlang $kirimAktivasiUlang,
    ) {}

    /**
     * Email baru: akun Belum aktif tanpa peran dengan username otomatis, lalu tautan aktivasi 7 hari. Email lama:
     * Aktif mendapat pemberitahuan dan tautan masuk, Belum aktif tautan aktivasi baru, nonaktif otomatis tautan
     * aktivasi ulang, dan nonaktif manual pemberitahuan tanpa tautan. Ditolak jika tidak ada periode yang Dibuka.
     *
     * Mengembalikan true jika email itu sudah milik akun Aktif. Nomor HP hanya dipakai untuk akun baru: formulirnya
     * publik, sehingga data akun yang sudah ada tidak diubah dari sini.
     *
     * @param  array{nama?: mixed, email?: mixed, no_hp?: mixed}  $data
     *
     * @throws ValidationException
     */
    public function handle(array $data): bool
    {
        $isian = Validator::make(
            ['nama' => trim((string) ($data['nama'] ?? '')), 'email' => mb_strtolower(trim((string) ($data['email'] ?? ''))), 'no_hp' => trim((string) ($data['no_hp'] ?? ''))],
            ['nama' => ['required', 'string', 'max:100'], 'email' => ['required', 'email', 'max:255'], 'no_hp' => AturanIsianAkun::noHpWajib()],
            AturanIsianAkun::pesanNoHp(),
            ['nama' => 'nama lengkap', 'email' => 'email', 'no_hp' => 'nomor HP'],
        )->validate();

        if (PeriodePpdb::dibuka() === null) {
            throw ValidationException::withMessages(['email' => 'Pendaftaran PPDB belum dibuka.']);
        }

        $akun = Akun::query()->where('email', $isian['email'])->first();

        if ($akun === null) {
            $akun = $this->buatAkun($isian['nama'], $isian['email'], $isian['no_hp']);

            if ($akun->wasRecentlyCreated) {
                $this->kirimAktivasi->handle($akun, $akun, mandiri: true);

                return false;
            }
        }

        match (true) {
            $akun->status === Akun::STATUS_AKTIF => $akun->notify(new AkunSudahAda),
            $akun->status === Akun::STATUS_BELUM_AKTIF => $this->kirimAktivasi->handle($akun, $akun, mandiri: true),
            $akun->nonaktifOtomatis() => $this->kirimAktivasiUlang->handle($akun),
            default => $akun->notify(new AkunDinonaktifkan(dariPpdb: true)),
        };

        return $akun->status === Akun::STATUS_AKTIF;
    }

    /**
     * Membuat akun Belum aktif tanpa peran dan mencatatnya di log. Jika email yang sama baru saja didaftarkan dari
     * permintaan lain, akun itu yang dipakai.
     */
    private function buatAkun(string $nama, string $email, string $noHp): Akun
    {
        try {
            $akun = Akun::query()->create([
                'nama' => $nama,
                'email' => $email,
                'username' => app(UsernameAkun::class)->saran($email),
                'no_hp' => $noHp,
                'status' => Akun::STATUS_BELUM_AKTIF,
            ]);
        } catch (UniqueConstraintViolationException) {
            return Akun::query()->where('email', $email)->firstOrFail();
        }

        $this->catat->handle(
            AksiLog::Tambah,
            "mendaftarkan akun calon wali {$akun->nama} lewat formulir PPDB",
            $akun,
            nilaiBaru: ['nama' => $akun->nama, 'email' => $akun->email, 'username' => $akun->username, 'no_hp' => $akun->no_hp],
            pelaku: $akun,
        );

        return $akun;
    }
}
