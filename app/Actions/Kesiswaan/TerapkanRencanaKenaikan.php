<?php

namespace App\Actions\Kesiswaan;

use App\Actions\Sistem\CatatLog;
use App\Enums\Kesiswaan\HasilKenaikan;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Sistem\AksiLog;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\PenempatanKelas;
use App\Models\Kesiswaan\RencanaKenaikan;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Sistem\Akun;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

/**
 * Menerapkan rencana kenaikan kelas saat tahun tujuan diaktifkan (alur 4, spec 2.6). Dipanggil
 * AktifkanTahunAjaran di dalam transaksinya, sebelum status tahun berganti, sehingga gagal satu berarti
 * aktivasi seluruhnya batal.
 */
class TerapkanRencanaKenaikan
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Memilah rencana tahun tujuan yang belum diterapkan: yang akan diterapkan, dan yang dilewati beserta alasannya
     * (murid tidak lagi Aktif, atau sudah ditempatkan di tahun tujuan). Dipakai juga peringatan sebelum aktivasi.
     *
     * @return array{berlaku: Collection<int, RencanaKenaikan>, dilewati: list<array{murid: string, alasan: string}>}
     */
    public function pilah(TahunAjaran $tujuan): array
    {
        $rencana = RencanaKenaikan::query()
            ->where('tahun_ajaran_id', $tujuan->id)
            ->whereNull('diterapkan_pada')
            ->with(['murid', 'kelasTujuan'])
            ->get()
            ->sortBy(fn (RencanaKenaikan $r): string => $r->murid->nama_lengkap)
            ->values();

        $ditempatkan = PenempatanKelas::query()
            ->whereIn('murid_id', $rencana->pluck('murid_id'))
            ->whereHas('kelas', fn ($k) => $k->where('tahun_ajaran_id', $tujuan->id))
            ->with('kelas')
            ->get()
            ->keyBy('murid_id');

        $berlaku = collect();
        $dilewati = [];

        foreach ($rencana as $baris) {
            $murid = $baris->murid;

            if ($murid->status !== StatusMurid::Aktif) {
                $dilewati[] = ['murid' => $murid->nama_lengkap, 'alasan' => "berstatus {$murid->status->label()}"];
            } elseif ($ditempatkan->has($murid->id)) {
                $dilewati[] = ['murid' => $murid->nama_lengkap, 'alasan' => "sudah ditempatkan di kelas {$ditempatkan->get($murid->id)->kelas->nama}"];
            } else {
                $berlaku->push($baris);
            }
        }

        return ['berlaku' => $berlaku, 'dilewati' => $dilewati];
    }

    /**
     * Jumlah rencana yang akan diterapkan per hasil, untuk dialog Aktifkan.
     *
     * @return array{naik: int, tinggal_kelas: int, lulus: int}
     */
    public function ringkasan(TahunAjaran $tujuan): array
    {
        $jumlah = ['naik' => 0, 'tinggal_kelas' => 0, 'lulus' => 0];

        foreach ($this->pilah($tujuan)['berlaku'] as $rencana) {
            $jumlah[$rencana->hasil->value]++;
        }

        return $jumlah;
    }

    /**
     * Hari terakhir di tahun lama: tanggal selesai tahun lama, tetapi tidak melewati sehari sebelum tahun tujuan mulai.
     * Tanpa tahun lama, sehari sebelum tahun tujuan mulai.
     */
    public function hariTerakhir(?TahunAjaran $lama, TahunAjaran $tujuan): CarbonInterface
    {
        $sebelumTujuan = $tujuan->tanggal_mulai->copy()->subDay();

        return $lama === null ? $sebelumTujuan : $lama->tanggal_selesai->copy()->min($sebelumTujuan);
    }

    /**
     * Menerapkan rencana: naik dan tinggal kelas membuka penempatan baru mulai tanggal mulai tahun tujuan, lulus
     * mengubah status menjadi Lulus dengan tanggal keluar hari terakhir tahun lama. Lalu semua penempatan tahun lama
     * yang masih berjalan ditutup pada hari terakhir itu. Mengembalikan ringkasan untuk log aktivasi.
     *
     * @return array{naik: int, tinggal_kelas: int, lulus: int, dilewati: list<array{murid: string, alasan: string}>, penempatan_ditutup: int}
     */
    public function handle(Akun $pelaku, ?TahunAjaran $lama, TahunAjaran $tujuan, string $kodeKelompok): array
    {
        Gate::forUser($pelaku)->authorize('akademik.kelola');

        $hariTerakhir = $this->hariTerakhir($lama, $tujuan);
        $hasil = ['naik' => 0, 'tinggal_kelas' => 0, 'lulus' => 0, 'dilewati' => [], 'penempatan_ditutup' => 0];

        // Murid yang punya rencana dikunci lebih dulu agar status dan penempatannya tidak berubah selama penerapan.
        Murid::query()
            ->whereIn('id', RencanaKenaikan::query()->where('tahun_ajaran_id', $tujuan->id)->whereNull('diterapkan_pada')->select('murid_id'))
            ->lockForUpdate()
            ->get();

        $pilahan = $this->pilah($tujuan);
        $hasil['dilewati'] = $pilahan['dilewati'];

        foreach ($pilahan['berlaku'] as $rencana) {
            $murid = $rencana->murid;
            $hasil['penempatan_ditutup'] += $this->tutupPenempatan($murid, $tujuan, $hariTerakhir);

            if ($rencana->hasil === HasilKenaikan::Lulus) {
                $this->luluskan($pelaku, $murid, $hariTerakhir, $kodeKelompok);
            } else {
                $this->tempatkan($pelaku, $rencana, $tujuan, $kodeKelompok);
            }

            $rencana->update(['diterapkan_pada' => now()]);
            $hasil[$rencana->hasil->value]++;
        }

        if ($lama !== null) {
            $hasil['penempatan_ditutup'] += $this->tutupSisaPenempatan($lama, $hariTerakhir);
        }

        return $hasil;
    }

    /**
     * Menutup penempatan murid yang masih berjalan di luar tahun tujuan pada hari terakhir tahun lama
     * (tidak sebelum tanggal mulainya sendiri). Mengembalikan jumlah yang ditutup.
     */
    private function tutupPenempatan(Murid $murid, TahunAjaran $tujuan, CarbonInterface $hariTerakhir): int
    {
        $terbuka = $murid->penempatan()
            ->whereNull('tanggal_selesai')
            ->whereHas('kelas', fn ($k) => $k->where('tahun_ajaran_id', '!=', $tujuan->id))
            ->get();

        foreach ($terbuka as $penempatan) {
            $penempatan->update(['tanggal_selesai' => $penempatan->tanggal_mulai->copy()->max($hariTerakhir)->toDateString()]);
        }

        return $terbuka->count();
    }

    /**
     * Mengubah murid menjadi Lulus dengan tanggal keluar hari terakhir tahun lama (spec 2.6 Keputusan 1).
     */
    private function luluskan(Akun $pelaku, Murid $murid, CarbonInterface $hariTerakhir, string $kodeKelompok): void
    {
        $murid->forceFill([
            'status' => StatusMurid::Lulus,
            'tanggal_keluar' => $hariTerakhir->toDateString(),
            'sekolah_tujuan' => null,
            'alasan_keluar' => null,
            'keterangan_keluar' => null,
        ])->save();

        $this->catat->handle(
            AksiLog::MuridStatus,
            "mengubah status murid {$murid->nama_lengkap} menjadi Lulus lewat kenaikan kelas (tanggal keluar {$hariTerakhir->format('d/m/Y')})",
            $murid,
            nilaiLama: ['status' => StatusMurid::Aktif->value],
            nilaiBaru: ['status' => StatusMurid::Lulus->value, 'tanggal_keluar' => $hariTerakhir->toDateString()],
            pelaku: $pelaku,
            kodeKelompok: $kodeKelompok,
        );
    }

    /**
     * Membuka penempatan murid di kelas tujuan mulai tanggal mulai tahun tujuan.
     */
    private function tempatkan(Akun $pelaku, RencanaKenaikan $rencana, TahunAjaran $tujuan, string $kodeKelompok): void
    {
        $murid = $rencana->murid;
        $kelas = $rencana->kelasTujuan;

        PenempatanKelas::query()->create([
            'murid_id' => $murid->id,
            'kelas_id' => $kelas->id,
            'tanggal_mulai' => $tujuan->tanggal_mulai->toDateString(),
        ]);

        $this->catat->handle(
            AksiLog::MuridTempatkan,
            "menempatkan murid {$murid->nama_lengkap} di kelas {$kelas->nama} ({$tujuan->nama}) mulai {$tujuan->tanggal_mulai->format('d/m/Y')} lewat kenaikan kelas ({$rencana->hasil->label()})",
            $murid,
            nilaiBaru: ['kelas_id' => $kelas->id, 'kelas' => $kelas->nama, 'tanggal_mulai' => $tujuan->tanggal_mulai->toDateString(), 'hasil' => $rencana->hasil->value],
            pelaku: $pelaku,
            kodeKelompok: $kodeKelompok,
        );
    }

    /**
     * Menutup semua penempatan yang masih berjalan di kelas tahun lama, karena tahun itu dikunci dan penempatan harus
     * di dalam tahun ajaran kelasnya (spec 2.6 Keputusan 2). Mengembalikan jumlah yang ditutup.
     */
    private function tutupSisaPenempatan(TahunAjaran $lama, CarbonInterface $hariTerakhir): int
    {
        $terbuka = PenempatanKelas::query()
            ->whereNull('tanggal_selesai')
            ->whereHas('kelas', fn ($k) => $k->where('tahun_ajaran_id', $lama->id))
            ->get();

        foreach ($terbuka as $penempatan) {
            $penempatan->update(['tanggal_selesai' => $penempatan->tanggal_mulai->copy()->max($hariTerakhir)->toDateString()]);
        }

        return $terbuka->count();
    }
}
