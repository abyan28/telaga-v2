<?php

namespace App\Policies;

use App\Models\Pengguna;
use App\Models\Siswa;
use App\Support\Rbac\LingkupData;

/**
 * Policy data siswa: izin + lingkup (kelas/anak/semua). Dipakai oleh controller melalui
 * `$this->authorize('view', $siswa)` atau `Gate::forUser()->allows(...)`.
 */
class SiswaPolicy
{
    public function __construct(private readonly LingkupData $lingkup) {}

    public function viewAny(Pengguna $pengguna): bool
    {
        return $pengguna->punyaIzin('siswa.siswa.lihat');
    }

    public function view(Pengguna $pengguna, Siswa $siswa): bool
    {
        return $this->lingkup->bolehAksesSiswa($pengguna, $siswa, 'siswa.siswa.lihat');
    }

    public function create(Pengguna $pengguna): bool
    {
        return $pengguna->lingkupIzin('siswa.siswa.buat') === 'semua';
    }

    public function update(Pengguna $pengguna, Siswa $siswa): bool
    {
        return $this->lingkup->bolehAksesSiswa($pengguna, $siswa, 'siswa.siswa.ubah');
    }

    public function lihatAbsensi(Pengguna $pengguna, Siswa $siswa): bool
    {
        return $this->lingkup->bolehAksesSiswa($pengguna, $siswa, 'siswa.absensi.lihat');
    }

    public function catatAbsensi(Pengguna $pengguna, Siswa $siswa): bool
    {
        return $this->lingkup->bolehAksesSiswa($pengguna, $siswa, 'siswa.absensi.catat');
    }

    public function lihatKesehatan(Pengguna $pengguna, Siswa $siswa): bool
    {
        return $this->lingkup->bolehAksesSiswa($pengguna, $siswa, 'siswa.kesehatan.lihat');
    }

    public function ubahKesehatan(Pengguna $pengguna, Siswa $siswa): bool
    {
        return $this->lingkup->bolehAksesSiswa($pengguna, $siswa, 'siswa.kesehatan.ubah');
    }
}
