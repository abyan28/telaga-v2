<?php

namespace App\Actions\Pengumuman;

use App\Enums\Pengumuman\SasaranPengumuman;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Tingkat;
use App\Models\Ppdb\PeriodePpdb;
use App\Models\Sistem\Akun;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

/**
 * Aturan sasaran pengumuman yang dipakai saat menyimpan dan menerbitkan (alur 8, Pembuat): pemegang izin kirim boleh ke
 * semua sasaran, wali kelas hanya ke kelas yang sedang diwalikannya.
 */
class AturanPengumuman
{
    /**
     * Memastikan akun boleh membuat pengumuman. Dilempar AuthorizationException jika tidak punya izin kirim sama sekali.
     */
    public static function periksaPembuat(Akun $akun): void
    {
        if (! $akun->can('pengumuman.kirim') && ! $akun->can('pengumuman.kirim_kelas')) {
            throw new AuthorizationException('Anda tidak berizin mengirim pengumuman.');
        }
    }

    /**
     * Memeriksa sasaran dan rinciannya: rincian wajib untuk sasaran selain Semua, setiap id harus ada, dan pemegang
     * izin kelas sendiri hanya boleh memilih kelas yang diwalikannya hari ini.
     *
     * @param  list<int>  $rincian
     */
    public static function periksaSasaran(Akun $akun, SasaranPengumuman $sasaran, array $rincian): void
    {
        if ($sasaran !== SasaranPengumuman::Semua && $rincian === []) {
            throw ValidationException::withMessages(['sasaran_rincian' => 'Pilih minimal satu '.match ($sasaran) {
                SasaranPengumuman::Tingkat => 'tingkat',
                SasaranPengumuman::Kelas => 'kelas',
                default => 'periode PPDB',
            }.'.']);
        }

        $ada = match ($sasaran) {
            SasaranPengumuman::Tingkat => Tingkat::query()->whereIn('id', $rincian)->count(),
            SasaranPengumuman::Kelas => Kelas::query()->whereIn('id', $rincian)->count(),
            SasaranPengumuman::PendaftarPpdb => PeriodePpdb::query()->whereIn('id', $rincian)->count(),
            SasaranPengumuman::Semua => 0,
        };

        if ($sasaran !== SasaranPengumuman::Semua && $ada !== count($rincian)) {
            throw ValidationException::withMessages(['sasaran_rincian' => 'Ada pilihan penerima yang tidak ditemukan.']);
        }

        if ($akun->can('pengumuman.kirim')) {
            return;
        }

        $diwalikan = $sasaran === SasaranPengumuman::Kelas
            ? Kelas::query()->diampuOleh($akun, hanyaWaliKelas: true)->whereIn('kelas.id', $rincian)->count()
            : -1;

        if ($diwalikan !== count($rincian)) {
            throw ValidationException::withMessages(['sasaran' => 'Wali kelas hanya dapat mengirim pengumuman ke kelas yang sedang diwalikannya.']);
        }
    }
}
