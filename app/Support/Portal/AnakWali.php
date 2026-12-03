<?php

namespace App\Support\Portal;

use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Anak yang tertaut ke akun wali dan anak yang sedang dipilih di portal (spec 2.7). Pilihan diingat di sesi, agar
 * Beranda, Tagihan, Absensi, dan Rapor memakai anak yang sama. Semua pembacaan lewat `Akun::anak()`, jadi wali
 * tidak pernah mendapat anak yang bukan miliknya.
 */
class AnakWali
{
    /** Kunci sesi untuk id anak yang dipilih. */
    public const KUNCI_SESI = 'portal.anak_id';

    /**
     * Anak yang tertaut ke akun, berurutan nama. `kelas` berisi kelas hari ini, atau label status jika anak
     * tidak punya penempatan yang berlaku (misalnya Lulus atau Calon).
     *
     * @return list<array{id: int, nama: string, kelas: string}>
     */
    public function daftar(Akun $akun): array
    {
        return $akun->anak()
            ->with('penempatanHariIni.kelas')
            ->orderBy('nama_lengkap')
            ->get()
            ->map(fn (Murid $murid): array => [
                'id' => $murid->id,
                'nama' => $murid->nama_lengkap,
                'kelas' => $murid->penempatanHariIni?->kelas->nama ?? $murid->status->label(),
            ])
            ->values()
            ->all();
    }

    /**
     * Anak yang sedang dipilih. Jika sesi kosong atau menyimpan anak yang bukan milik akun ini, anak pertama dipakai.
     * Hasilnya null jika akun belum punya anak.
     *
     * @return array{id: int, nama: string, kelas: string}|null
     */
    public function terpilih(Akun $akun): ?array
    {
        $daftar = $this->daftar($akun);
        $id = session(self::KUNCI_SESI);

        foreach ($daftar as $anak) {
            if ($anak['id'] === $id) {
                return $anak;
            }
        }

        return $daftar[0] ?? null;
    }

    /**
     * Murid lengkap untuk anak yang sedang dipilih, atau null jika belum ada anak.
     */
    public function murid(Akun $akun): ?Murid
    {
        $anak = $this->terpilih($akun);

        return $anak === null ? null : $akun->anak()->with('penempatanHariIni.kelas')->find($anak['id']);
    }

    /**
     * Memilih anak. Id yang bukan anak akun ini ditolak, sehingga permintaan yang dipalsukan tidak berpengaruh.
     *
     * @throws AuthorizationException
     */
    public function pilih(Akun $akun, int $id): void
    {
        if (! $akun->anak()->whereKey($id)->exists()) {
            throw new AuthorizationException('Anak ini tidak tertaut ke akun Anda.');
        }

        session([self::KUNCI_SESI => $id]);
    }
}
