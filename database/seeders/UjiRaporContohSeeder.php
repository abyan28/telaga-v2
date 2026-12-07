<?php

namespace Database\Seeders;

use App\Actions\Rapor\BuatDrafRapor;
use App\Actions\Rapor\SimpanIsiRapor;
use App\Actions\Rapor\SimpanPengukuran;
use App\Enums\Kesiswaan\JenisPenugasan;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Rapor\JenisDaftarRapor;
use App\Enums\Rapor\JenisRapor;
use App\Models\Absensi\AbsensiKelas;
use App\Models\Absensi\AbsensiMurid;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\PenempatanKelas;
use App\Models\Kesiswaan\PenugasanGuru;
use App\Models\Kesiswaan\Semester;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Rapor\ButirCapaian;
use App\Models\Rapor\DaftarRapor;
use App\Models\Rapor\Rapor;
use App\Models\Sistem\Akun;
use App\Support\Absensi\KalenderSekolah;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Data bantu pemeriksaan browser tahap 7 (docs/prompt/7.10-gerbang-tahap-7.md), dijalankan sesudah `db:seed`. Menambah
 * akun `guru2` sebagai guru pendamping dan Guru Qiraati kelas A1, mengisi absensi A1 sampai kemarin, memberi NIS contoh,
 * serta membuat draf rapor A1 dengan isian Bima dan Citra sudah lengkap. Rapor Aisyah dibiarkan kosong.
 */
class UjiRaporContohSeeder extends Seeder
{
    /**
     * Menjalankan seeder. Aman diulang.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Seeder data contoh tidak boleh dijalankan di produksi.');
        }

        $tahun = TahunAjaran::query()->where('status', StatusTahunAjaran::Aktif)->firstOrFail();
        $kelas = Kelas::query()->where('tahun_ajaran_id', $tahun->id)->where('nama', 'A1')->firstOrFail();
        $semester = Semester::query()->where('tahun_ajaran_id', $tahun->id)->whereDate('tanggal_mulai', '<=', today())->orderByDesc('tanggal_mulai')->firstOrFail();
        $guru = Akun::query()->where('username', 'guru')->firstOrFail();
        $qiraati = $this->guruQiraati($guru, $kelas);
        $sampai = today()->subDay()->min($semester->tanggal_selesai);
        $murid = Murid::query()->whereIn('id', PenempatanKelas::query()->where('kelas_id', $kelas->id)->pluck('murid_id'))->orderBy('nama_lengkap')->get();

        foreach ($murid->values() as $urut => $anak) {
            if ($anak->nis === null) {
                $anak->forceFill(['nis' => '10000000000026'.str_pad((string) ($urut + 1), 4, '0', STR_PAD_LEFT)])->save();
            }
        }

        $kalender = app(KalenderSekolah::class);

        for ($hari = $semester->tanggal_mulai->copy(); $hari->lte($sampai); $hari->addDay()) {
            if (! $kalender->hariEfektif($hari)) {
                continue;
            }

            AbsensiKelas::query()->firstOrCreate(['kelas_id' => $kelas->id, 'tanggal' => $hari->toDateString()], ['disimpan_oleh_id' => $guru->id]);

            foreach ($murid as $anak) {
                AbsensiMurid::query()->firstOrCreate(['murid_id' => $anak->id, 'tanggal' => $hari->toDateString()], ['kelas_id' => $kelas->id, 'status' => 'hadir', 'diubah_oleh_id' => $guru->id]);
            }
        }

        app(BuatDrafRapor::class)->handle($guru, $kelas, $semester);

        foreach ($murid->filter(fn (Murid $anak): bool => ! str_starts_with($anak->nama_lengkap, 'Aisyah')) as $anak) {
            $this->isiRapor($guru, $kelas, $semester, $anak);
            app(SimpanPengukuran::class)->handle($guru, $anak, $kelas, ['tanggal_ukur' => $sampai->toDateString(), 'tinggi_badan' => 105, 'berat_badan' => 17, 'lingkar_kepala' => 49.5]);
        }

        $this->command?->info("Siap: kelas A1 semester {$semester->jenis->label()}, absensi sampai {$sampai->format('d/m/Y')}, Guru Qiraati: {$qiraati->username}.");
    }

    /**
     * Akun `guru2` (salinan peran `guru`) beserta penugasannya sebagai pendamping dan Guru Qiraati.
     */
    private function guruQiraati(Akun $guru, Kelas $kelas): Akun
    {
        $akun = Akun::query()->where('username', 'guru2')->first();

        if ($akun === null) {
            $akun = $guru->replicate();
            $akun->forceFill(['username' => 'guru2', 'email' => 'guru2@contoh.test', 'nama' => 'Guru Qiraati Contoh', 'password' => 'password', 'remember_token' => null])->save();
            $akun->peran()->sync($guru->peran->modelKeys());
        }

        PenugasanGuru::query()->firstOrCreate(
            ['kelas_id' => $kelas->id, 'akun_id' => $akun->id],
            ['jenis' => JenisPenugasan::GuruPendamping, 'guru_qiraati' => true, 'tanggal_mulai' => $kelas->tahunAjaran->tanggal_mulai],
        );

        return $akun;
    }

    /**
     * Melengkapi isian rapor utama satu anak.
     */
    private function isiRapor(Akun $guru, Kelas $kelas, Semester $semester, Murid $anak): void
    {
        $rapor = Rapor::query()->jenis(JenisRapor::Utama)->where('murid_id', $anak->id)->where('semester_id', $semester->id)->orderByDesc('versi')->firstOrFail();

        if (! $rapor->dapatDiubah()) {
            return;
        }

        $daftar = fn (JenisDaftarRapor $jenis): array => DaftarRapor::query()->where('tahun_ajaran_id', $kelas->tahun_ajaran_id)->where('jenis', $jenis->value)->where('aktif', true)->orderBy('urutan')->pluck('id')->all();
        $predikat = $daftar(JenisDaftarRapor::PredikatPancaCinta)[0];

        app(SimpanIsiRapor::class)->handle($guru, $rapor, [
            'capaian' => ButirCapaian::query()->where('aktif', true)->whereRelation('bagian', 'tahun_ajaran_id', $kelas->tahun_ajaran_id)->pluck('id')->mapWithKeys(fn ($id): array => [$id => 'bsh'])->all(),
            'capaian_kokurikuler' => "Ananda {$anak->nama_lengkap} aktif mengikuti kegiatan.",
            'refleksi_guru' => 'Alhamdulillah, perkembangannya baik.',
            'panca_cinta' => collect($daftar(JenisDaftarRapor::AspekPancaCinta))->mapWithKeys(fn ($id): array => [$id => ['predikat_id' => $predikat, 'deskripsi' => 'Baik sekali.']])->all(),
            'lampiran' => collect($daftar(JenisDaftarRapor::DimensiProfil))->mapWithKeys(fn ($id): array => [$id => ['capaian' => 'Berkembang dengan baik.', 'foto_kegiatan_id' => null]])->all(),
        ]);
    }
}
