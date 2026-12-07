<?php

namespace App\Support\Rapor;

use App\Enums\Sistem\Izin;
use App\Models\Kesiswaan\Kelas;
use App\Models\Sistem\Akun;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

/**
 * Aturan siapa boleh mencatat dan melihat pengukuran tumbuh kembang sebuah kelas (alur 9, Pengukuran tumbuh kembang;
 * alur 1, izin Pengukuran tumbuh kembang). Wali kelas dan guru pendamping mencatat kelasnya selama penugasan berlaku;
 * pemegang `pengukuran.lihat` (Operator, Kepala RA) melihat semua kelas; tahun ajaran Selesai terkunci.
 */
class AturanPengukuran
{
    /**
     * Apakah akun sedang mengampu kelas itu dengan izin mencatat pengukuran. Tidak memeriksa penguncian tahun ajaran.
     */
    public static function mengampu(Akun $akun, Kelas $kelas): bool
    {
        return $akun->punyaIzin(Izin::PengukuranCatatKelas)
            && Kelas::query()->whereKey($kelas->id)->diampuOleh($akun)->exists();
    }

    /**
     * Apakah akun boleh mencatat pengukuran kelas itu saat ini: mengampu dan tahun ajarannya belum Selesai.
     */
    public static function bolehMencatat(Akun $akun, Kelas $kelas): bool
    {
        $kelas->loadMissing('tahunAjaran');

        return self::mengampu($akun, $kelas) && ! $kelas->tahunAjaran->terkunci();
    }

    /**
     * Apakah akun boleh melihat pengukuran kelas itu: pemegang `pengukuran.lihat`, atau guru yang pernah atau sedang
     * mengampu kelas itu.
     */
    public static function bolehMelihat(Akun $akun, Kelas $kelas): bool
    {
        if ($akun->punyaIzin(Izin::PengukuranLihat)) {
            return true;
        }

        return $akun->punyaIzin(Izin::PengukuranCatatKelas)
            && Kelas::query()->whereKey($kelas->id)->pernahDiampuOleh($akun)->exists();
    }

    /**
     * Memastikan akun boleh mencatat pengukuran kelas itu, atau melempar galat.
     *
     * @throws AuthorizationException jika akun tidak mengampu kelas itu atau tidak berizin
     * @throws ValidationException jika tahun ajaran kelas sudah Selesai
     */
    public static function periksaMencatat(Akun $akun, Kelas $kelas): void
    {
        if (! self::mengampu($akun, $kelas)) {
            throw new AuthorizationException('Anda tidak mengampu kelas ini, jadi tidak dapat mencatat pengukurannya.');
        }

        $kelas->loadMissing('tahunAjaran');

        if ($kelas->tahunAjaran->terkunci()) {
            throw ValidationException::withMessages(['kelas_id' => "Tahun ajaran {$kelas->tahunAjaran->nama} sudah Selesai dan datanya dikunci."]);
        }
    }
}
