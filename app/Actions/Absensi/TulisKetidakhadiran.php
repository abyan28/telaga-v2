<?php

namespace App\Actions\Absensi;

use App\Models\Absensi\AbsensiPegawai;
use App\Models\Absensi\JenisKetidakhadiran;
use App\Models\Sistem\Akun;
use App\Support\Absensi\KalenderSekolah;
use Carbon\CarbonInterface;

/**
 * Mencatat ketidakhadiran pada setiap hari kerja dalam rentang (alur 10). Satu baris berisi absen atau ketidakhadiran,
 * jadi jam Masuk dan Pulang yang sudah ada dikosongkan dan nilai lamanya dikembalikan untuk dicatat di log. Dipakai
 * pencatatan oleh Operator, koreksi, dan penerimaan pengajuan. Dipanggil di dalam transaksi pemanggilnya.
 */
class TulisKetidakhadiran
{
    public function __construct(private KalenderSekolah $kalender) {}

    /**
     * Menulis ketidakhadiran.
     *
     * @param  array<string, mixed>  $tambahan  kolom lain yang ikut ditulis, misalnya `dikoreksi_oleh_id`
     * @return array{hari: int, ditimpa: array<string, array<string, mixed>>}
     */
    public function handle(Akun $pegawai, JenisKetidakhadiran $jenis, CarbonInterface $mulai, CarbonInterface $selesai, ?string $keterangan, array $tambahan = []): array
    {
        $hari = 0;
        $ditimpa = [];

        foreach ($this->kalender->hariKerjaDalam($mulai, $selesai) as $tanggal) {
            $catatan = AbsensiPegawai::query()->where('akun_id', $pegawai->id)->whereDate('tanggal', $tanggal)->lockForUpdate()->first();

            if ($catatan !== null) {
                $ditimpa[$tanggal->toDateString()] = $catatan->ringkasan();
            }

            $kolom = $tambahan + [
                'jenis_ketidakhadiran_id' => $jenis->id,
                'pengajuan_ketidakhadiran_id' => null,
                'keterangan' => $keterangan,
                'jam_masuk' => null,
                'titik_masuk_id' => null,
                'jarak_masuk' => null,
                'akurasi_masuk' => null,
                'jam_pulang' => null,
                'titik_pulang_id' => null,
                'jarak_pulang' => null,
                'akurasi_pulang' => null,
            ];

            if ($catatan === null) {
                $resmi = $this->kalender->jamKerja($tanggal);
                AbsensiPegawai::query()->create($kolom + [
                    'akun_id' => $pegawai->id,
                    'tanggal' => $tanggal->toDateString(),
                    'jam_masuk_resmi' => $resmi['masuk'].':00',
                    'jam_pulang_resmi' => $resmi['pulang'].':00',
                ]);
            } else {
                $catatan->update($kolom);
            }

            $hari++;
        }

        return ['hari' => $hari, 'ditimpa' => $ditimpa];
    }
}
