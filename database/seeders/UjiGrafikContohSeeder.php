<?php

namespace Database\Seeders;

use App\Actions\Keuangan\BuatPenagihan;
use App\Actions\Rapor\SimpanPengukuran;
use App\Enums\Absensi\StatusAbsensi;
use App\Enums\Keuangan\KodeJenisTagihan;
use App\Models\Absensi\AbsensiMurid;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\PenempatanKelas;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Keuangan\JenisTagihan;
use App\Models\Keuangan\Penagihan;
use App\Models\Sistem\Akun;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Data bantu pemeriksaan browser tahap 7A (docs/prompt/7A.5-gerbang-tahap-7a.md), dijalankan sesudah `db:seed`.
 * Melengkapi data UjiRaporContohSeeder dengan tren: pengukuran bulanan Aisyah dan Bima, beberapa hari tidak hadir,
 * serta dua tagihan yang sudah lewat jatuh tempo.
 */
class UjiGrafikContohSeeder extends Seeder
{
    /**
     * Menjalankan seeder. Aman diulang.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Seeder data contoh tidak boleh dijalankan di produksi.');
        }

        $this->call(UjiRaporContohSeeder::class);

        $tahun = TahunAjaran::aktif() ?? throw new RuntimeException('Belum ada tahun ajaran Aktif.');
        $kelas = Kelas::query()->where('tahun_ajaran_id', $tahun->id)->where('nama', 'A1')->firstOrFail();
        $murid = Murid::query()->whereIn('id', PenempatanKelas::query()->where('kelas_id', $kelas->id)->pluck('murid_id'))->orderBy('nama_lengkap')->take(2)->get();

        $this->pengukuran($kelas, $murid->all());
        $this->ketidakhadiran($murid->all());
        $this->tunggakan($murid->modelKeys());
    }

    /**
     * Satu pengukuran per bulan sejak tahun ajaran mulai sampai bulan lalu, dengan ukuran yang naik pelan.
     *
     * @param  array<int, Murid>  $murid
     */
    private function pengukuran(Kelas $kelas, array $murid): void
    {
        $guru = Akun::query()->where('username', 'guru')->firstOrFail();
        $bulan = $kelas->tahunAjaran->tanggal_mulai->copy()->startOfMonth();

        for ($ke = 0; $bulan->lt(today()->startOfMonth()); $ke++, $bulan->addMonth()) {
            foreach ($murid as $urut => $anak) {
                app(SimpanPengukuran::class)->handle($guru, $anak, $kelas, [
                    'tanggal_ukur' => $bulan->copy()->day(15)->toDateString(),
                    'tinggi_badan' => 101 + $urut + $ke * 0.6,
                    'berat_badan' => 15 + $urut + $ke * 0.3,
                    'lingkar_kepala' => 49 + $ke * 0.1,
                ]);
            }
        }
    }

    /**
     * Mengubah sebagian hari hadir menjadi sakit, izin, atau alpa agar persen kehadiran tiap bulan berbeda.
     *
     * @param  array<int, Murid>  $murid
     */
    private function ketidakhadiran(array $murid): void
    {
        $status = [StatusAbsensi::Sakit, StatusAbsensi::Izin, StatusAbsensi::Alpa];

        foreach ($murid as $urut => $anak) {
            $hari = AbsensiMurid::query()->where('murid_id', $anak->id)->orderBy('tanggal')->get();

            foreach ($hari as $ke => $satu) {
                if (($ke + $urut) % 9 === 4) {
                    $satu->update(['status' => $status[intdiv($ke, 9) % 3]]);
                }
            }
        }
    }

    /**
     * Dua penagihan yang jatuh temponya sudah lewat, untuk grafik tunggakan dan grafik tagihan wali.
     *
     * @param  array<int, int>  $murid
     */
    private function tunggakan(array $murid): void
    {
        $bendahara = Akun::query()->where('username', 'bendahara')->firstOrFail();

        foreach ([2 => 60_000, 1 => 40_000] as $lalu => $nominal) {
            $nama = "Kegiatan Contoh {$lalu} Bulan Lalu";

            if (Penagihan::query()->where('nama', $nama)->exists()) {
                continue;
            }

            app(BuatPenagihan::class)->handle($bendahara, [
                'jenis_tagihan_id' => JenisTagihan::berkode(KodeJenisTagihan::BiayaKegiatan)->id,
                'nama' => $nama,
                'nominal' => $nominal,
                'jatuh_tempo' => today()->subMonthsNoOverflow($lalu)->toDateString(),
                'sasaran' => BuatPenagihan::SASARAN_MURID,
                'murid_id' => $murid,
            ]);
        }
    }
}
