<?php

namespace App\Support\Rapor;

use App\Enums\Rapor\JenisRapor;
use App\Enums\Sistem\Izin;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\PenugasanGuru;
use App\Models\Kesiswaan\Semester;
use App\Models\Sistem\Akun;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

/**
 * Aturan siapa boleh mengisi dan melihat rapor sebuah kelas (alur 9, Penyusunan; alur 1, Batas data). Wali kelas dan
 * guru pendamping mengisi kelas yang diampunya selama penugasannya berlaku; Operator dan Kepala RA hanya melihat;
 * guru yang penugasannya sudah selesai hanya membaca. Tahun ajaran Selesai terkunci. Rapor hafalan hanya diisi dan
 * diajukan Guru Qiraati kelas itu (alur 9, Rapor hafalan).
 */
class AturanRapor
{
    /**
     * Tanggal akhir hitung semester: tanggal yang diatur, atau tanggal selesai semester jika belum diatur (alur 9).
     */
    public static function akhirHitung(Semester $semester): CarbonImmutable
    {
        return CarbonImmutable::parse(($semester->tanggal_akhir_hitung ?? $semester->tanggal_selesai)->toDateString());
    }

    /**
     * Apakah akun mengampu kelas itu saat ini dengan izin mengisi rapor. Tidak memeriksa penguncian tahun ajaran.
     */
    public static function mengampu(Akun $akun, Kelas $kelas): bool
    {
        return $akun->punyaIzin(Izin::RaporIsiKelas)
            && Kelas::query()->whereKey($kelas->id)->diampuOleh($akun)->exists();
    }

    /**
     * Apakah akun sedang menjadi wali kelas kelas itu dengan izin mengisi rapor. Hanya wali kelas yang dapat mengajukan
     * rapor ke Kepala RA (alur 9, Penyusunan).
     */
    public static function waliKelas(Akun $akun, Kelas $kelas): bool
    {
        return $akun->punyaIzin(Izin::RaporIsiKelas)
            && Kelas::query()->whereKey($kelas->id)->diampuOleh($akun, null, true)->exists();
    }

    /**
     * Apakah akun sedang menjadi Guru Qiraati kelas itu dengan izin mengisi rapor.
     */
    public static function guruQiraati(Akun $akun, Kelas $kelas): bool
    {
        return $akun->punyaIzin(Izin::RaporIsiKelas)
            && PenugasanGuru::query()->where('kelas_id', $kelas->id)->where('akun_id', $akun->id)
                ->where('guru_qiraati', true)->berlakuPada(today())->exists();
    }

    /**
     * Apakah akun boleh mengisi rapor jenis itu di kelas itu saat ini: pengampu kelas untuk rapor utama, Guru Qiraati
     * untuk rapor hafalan.
     */
    public static function mengisi(Akun $akun, Kelas $kelas, JenisRapor $jenis): bool
    {
        return $jenis === JenisRapor::Hafalan ? self::guruQiraati($akun, $kelas) : self::mengampu($akun, $kelas);
    }

    /**
     * Apakah akun boleh mengajukan rapor jenis itu ke Kepala RA: wali kelas untuk rapor utama, Guru Qiraati untuk rapor
     * hafalan.
     */
    public static function mengajukan(Akun $akun, Kelas $kelas, JenisRapor $jenis): bool
    {
        return $jenis === JenisRapor::Hafalan ? self::guruQiraati($akun, $kelas) : self::waliKelas($akun, $kelas);
    }

    /**
     * Memastikan akun memegang izin menyetujui, mengembalikan, dan membuka kembali rapor, dan tahun ajaran kelas belum
     * Selesai (alur 9, Persetujuan dan penerbitan, Revisi).
     *
     * @throws AuthorizationException jika akun tidak memegang `rapor.setujui`
     * @throws ValidationException jika tahun ajaran sudah Selesai
     */
    public static function periksaMenyetujui(Akun $akun, Kelas $kelas): void
    {
        if (! $akun->punyaIzin(Izin::RaporSetujui)) {
            throw new AuthorizationException('Anda tidak berizin menyetujui atau membuka kembali rapor.');
        }

        $kelas->loadMissing('tahunAjaran');

        if ($kelas->tahunAjaran->terkunci()) {
            throw ValidationException::withMessages(['rapor' => "Tahun ajaran {$kelas->tahunAjaran->nama} sudah Selesai dan rapornya dikunci."]);
        }
    }

    /**
     * Apakah akun boleh membuka rapor dan isiannya untuk kelas itu: pemegang `rapor.lihat`, atau guru yang pernah
     * atau sedang mengampu kelas itu.
     */
    public static function bolehMelihat(Akun $akun, Kelas $kelas): bool
    {
        if ($akun->punyaIzin(Izin::RaporLihat)) {
            return true;
        }

        return $akun->punyaIzin(Izin::RaporIsiKelas)
            && Kelas::query()->whereKey($kelas->id)->pernahDiampuOleh($akun)->exists();
    }

    /**
     * Memastikan akun boleh mengisi rapor, kelas, dan galeri kelas itu pada semester itu, atau melempar galat.
     *
     * @throws AuthorizationException jika akun tidak mengampu kelas itu atau tidak berizin
     * @throws ValidationException jika tahun ajaran Selesai atau semester bukan milik tahun ajaran kelas
     */
    public static function periksaMengisi(Akun $akun, Kelas $kelas, ?Semester $semester = null, JenisRapor $jenis = JenisRapor::Utama): void
    {
        if (! self::mengisi($akun, $kelas, $jenis)) {
            throw new AuthorizationException($jenis === JenisRapor::Hafalan
                ? 'Hanya Guru Qiraati kelas ini yang dapat mengisi rapor hafalannya.'
                : 'Anda tidak mengampu kelas ini, jadi tidak dapat mengisi rapornya.');
        }

        $kelas->loadMissing('tahunAjaran');

        if ($kelas->tahunAjaran->terkunci()) {
            throw ValidationException::withMessages(['kelas_id' => "Tahun ajaran {$kelas->tahunAjaran->nama} sudah Selesai dan datanya dikunci."]);
        }

        if ($semester !== null && $semester->tahun_ajaran_id !== $kelas->tahun_ajaran_id) {
            throw ValidationException::withMessages(['semester_id' => 'Semester itu bukan milik tahun ajaran kelas ini.']);
        }
    }
}
