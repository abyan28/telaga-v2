<?php

namespace App\Actions\Absensi;

use App\Models\Absensi\PerangkatAbsen;
use App\Models\Sistem\Akun;
use App\Models\Sistem\Pegawai;
use App\Support\Absensi\PendaftaranKartu;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Meminta HP absensi masuk mode pendaftaran kartu untuk satu pegawai (alur 10, Mendaftarkan kartu). Izin pegawai.kelola.
 * Kartu pertama yang ditempel di HP itu dalam 90 detik didaftarkan oleh CatatAbsenKartu. Hanya perangkat yang layarnya
 * sedang terbuka yang dapat dipilih.
 */
class MintaPendaftaranKartu
{
    public function __construct(private PendaftaranKartu $pendaftaran) {}

    /**
     * Membuat permintaan dan mengembalikan tokennya, yang dipakai jendela di laptop untuk membaca hasilnya.
     */
    public function handle(Akun $pelaku, Pegawai $pegawai, PerangkatAbsen $perangkat): string
    {
        Gate::forUser($pelaku)->authorize('update', $pegawai);

        if ($pegawai->akun_id === null) {
            throw ValidationException::withMessages(['kartu_nfc' => 'Pegawai ini belum punya akun, jadi belum dapat diabsen dengan kartu. Hubungkan ke akun lebih dulu.']);
        }

        if (! $perangkat->aktif || ! $perangkat->titik->aktif || ! $this->pendaftaran->siap($perangkat)) {
            throw ValidationException::withMessages(['perangkat' => 'HP absensi ini tidak aktif atau layarnya sedang tidak terbuka. Buka layar absen kartu di HP itu, lalu coba lagi.']);
        }

        return $this->pendaftaran->minta($perangkat, $pegawai->id, $pelaku->id);
    }

    /**
     * Membatalkan permintaan yang sedang menunggu. Hanya pemohonnya (atau pemegang izin yang sama) yang dapat membatalkan.
     */
    public function batalkan(Akun $pelaku, string $token): void
    {
        Gate::forUser($pelaku)->authorize('create', Pegawai::class);

        $perangkatId = Cache::get("pendaftaran-kartu-token:{$token}");
        $perangkat = $perangkatId === null ? null : PerangkatAbsen::query()->find($perangkatId);

        if ($perangkat !== null) {
            $this->pendaftaran->hapus($perangkat);
        }
    }
}
