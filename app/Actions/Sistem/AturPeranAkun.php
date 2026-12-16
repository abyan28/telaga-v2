<?php

namespace App\Actions\Sistem;

use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Absensi\PerangkatAbsen;
use App\Models\Sistem\Akun;
use App\Models\Sistem\Peran;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Mengganti daftar peran sebuah akun. Hanya Admin.
 */
class AturPeranAkun
{
    public function __construct(private CatatLog $catat, private AturWajibAbsen $wajibAbsen) {}

    /**
     * Menyimpan peran akun. Peran Wali tidak ikut diatur di sini karena diberikan
     * sistem saat akun ditautkan ke anak (alur 3), jadi Wali yang sudah ada
     * dipertahankan. Admin aktif terakhir tidak boleh kehilangan peran Admin.
     *
     * @param  list<int>  $daftarPeranId
     */
    public function handle(Akun $pelaku, Akun $akun, array $daftarPeranId): void
    {
        Gate::forUser($pelaku)->authorize('berikan', Peran::class);

        $daftarPeran = Peran::query()->whereIn('id', $daftarPeranId)->with('barisIzin')->get();

        if ($daftarPeran->count() !== count(array_unique($daftarPeranId))) {
            throw ValidationException::withMessages(['peran' => 'Peran tidak dikenal.']);
        }

        if ($daftarPeran->contains(fn (Peran $peran) => $peran->adalahWali())) {
            throw ValidationException::withMessages(['peran' => 'Peran Wali diberikan otomatis saat akun ditautkan ke anak.']);
        }

        // Akun perangkat absensi hanya boleh memegang izin layar absen kartu (alur 10).
        if ($akun->perangkatAbsen()->exists() && PerangkatAbsen::izinMelebihiLayarKartu($daftarPeran)) {
            throw ValidationException::withMessages(['peran' => 'Akun ini dipakai sebagai perangkat absensi, jadi hanya boleh berperan yang memegang izin layar absen kartu saja. Nonaktifkan perangkatnya lebih dulu bila akun ini mau dipakai lain.']);
        }

        DB::transaction(function () use ($pelaku, $akun, $daftarPeran) {
            $admin = Peran::bawaan(PeranBawaan::Admin);

            // Baris peran Admin dikunci agar dua Admin yang saling melepas
            // peran Admin pada saat bersamaan tidak menghabiskan semua Admin.
            Peran::query()->whereKey($admin->id)->lockForUpdate()->first();

            $tetapAdmin = $daftarPeran->contains(fn (Peran $peran) => $peran->is($admin));

            $adminAktif = $akun->status === Akun::STATUS_AKTIF && $akun->adalahAdmin();

            if (! $tetapAdmin && $adminAktif && ! $admin->adaAkunAktifSelain($akun)) {
                throw ValidationException::withMessages(['peran' => 'Akun ini satu-satunya Admin aktif. Berikan peran Admin ke akun lain dulu.']);
            }

            $idBaru = $daftarPeran->modelKeys();

            if ($akun->adalahWali()) {
                $idBaru[] = Peran::bawaan(PeranBawaan::Wali)->id;
            }

            $namaLama = $akun->peran()->orderBy('peran.nama')->pluck('peran.nama')->all();

            $akun->peran()->sync($idBaru);
            $akun->lupakanIzin();
            $this->wajibAbsen->sinkron($akun, $pelaku);

            $namaBaru = $akun->peran()->orderBy('peran.nama')->pluck('peran.nama')->all();

            if ($namaLama !== $namaBaru) {
                $this->catat->handle(
                    AksiLog::PeranAtur,
                    "mengatur peran akun {$akun->nama}",
                    $akun,
                    nilaiLama: ['peran' => $namaLama],
                    nilaiBaru: ['peran' => $namaBaru],
                    pelaku: $pelaku,
                );
            }
        });
    }
}
