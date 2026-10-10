<?php

namespace Tests\Concerns;

use App\Models\HubunganSiswaWali;
use App\Models\JenisPenugasan;
use App\Models\Kelas;
use App\Models\Orang;
use App\Models\Pegawai;
use App\Models\Pengguna;
use App\Models\PenugasanAkademik;
use App\Models\ProfilWali;
use App\Models\RiwayatPenempatanSiswa;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use Database\Seeders\JenisPenugasanSeeder;

/**
 * Pembantu tes untuk membangun data akademik minimum (kelas, penugasan, penempatan, hubungan wali).
 */
trait MembuatDataAkademik
{
    protected function buatTahunAjaran(): TahunAjaran
    {
        return TahunAjaran::query()->firstOrCreate(['nama' => '2026/2027'], [
            'tanggal_mulai' => '2026-07-01', 'tanggal_selesai' => '2027-06-30', 'status' => 'aktif',
        ]);
    }

    protected function buatKelas(string $nama): Kelas
    {
        return Kelas::query()->create(['id_tahun_ajaran' => $this->buatTahunAjaran()->id_tahun_ajaran, 'nama' => $nama]);
    }

    protected function buatSiswa(?Kelas $kelas = null): Siswa
    {
        $siswa = Siswa::query()->create(['id_orang' => Orang::factory()->create()->id_orang, 'status' => 'aktif']);

        if ($kelas !== null) {
            RiwayatPenempatanSiswa::query()->create([
                'id_siswa' => $siswa->id_siswa, 'id_kelas' => $kelas->id_kelas, 'tanggal_mulai' => '2026-07-01', 'status' => 'aktif',
            ]);
        }

        return $siswa;
    }

    /** Pegawai + penugasan ke kelas (kode jenis: wali_kelas | guru_pendamping). */
    protected function tugaskanGuru(Pengguna $guru, Kelas $kelas, string $kodeJenis = 'wali_kelas', ?string $mulai = null, ?string $selesai = null): PenugasanAkademik
    {
        (new JenisPenugasanSeeder)->run();
        $pegawai = Pegawai::query()->firstOrCreate(['id_orang' => $guru->id_orang], ['status_kerja' => 'aktif']);

        return PenugasanAkademik::query()->create([
            'id_pegawai' => $pegawai->id_pegawai,
            'id_kelas' => $kelas->id_kelas,
            'id_jenis_penugasan' => JenisPenugasan::query()->where('kode', $kodeJenis)->value('id_jenis_penugasan'),
            'tanggal_mulai' => $mulai ?? '2026-07-01',
            'tanggal_selesai' => $selesai,
        ]);
    }

    protected function hubungkanWali(Pengguna $wali, Siswa $siswa, string $status = 'terverifikasi'): HubunganSiswaWali
    {
        $profil = ProfilWali::query()->firstOrCreate(['id_orang' => $wali->id_orang]);

        return HubunganSiswaWali::query()->create([
            'id_siswa' => $siswa->id_siswa, 'id_profil_wali' => $profil->id_profil_wali,
            'jenis_hubungan' => 'ibu', 'status_verifikasi' => $status,
            'dasar_verifikasi' => $status === 'terverifikasi' ? 'penerimaan_ppdb' : null,
        ]);
    }
}
