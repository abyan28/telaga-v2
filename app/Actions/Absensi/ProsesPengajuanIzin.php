<?php

namespace App\Actions\Absensi;

use App\Actions\Sistem\CatatLog;
use App\Enums\Absensi\StatusPengajuanIzin;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\Izin;
use App\Enums\Sistem\LingkupData;
use App\Models\Absensi\AbsensiMurid;
use App\Models\Absensi\PengajuanIzin;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\PenempatanKelas;
use App\Models\Sistem\Akun;
use App\Support\Absensi\RekapAbsensi;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Wali kelas atau Operator memproses pengajuan izin dan sakit (alur 8). Menerima mengisi status Sakit atau Izin pada
 * setiap hari efektif dalam rentang yang muridnya punya penempatan, menimpa status yang sudah ada, tanpa menyentuh penanda
 * `absensi_kelas` (hari itu tetap Belum diisi sampai guru menyimpan). Menolak wajib beralasan. Wali dikabari.
 */
class ProsesPengajuanIzin
{
    public function __construct(private CatatLog $catat, private KabariPengajuanIzin $kabari, private RekapAbsensi $rekap) {}

    /**
     * Status absensi lama setiap hari efektif dalam rentang pengajuan, untuk dilihat sebelum menerima. Hari yang muridnya
     * belum ditempatkan dilewati.
     *
     * @return list<array{tanggal: Carbon, status: string|null, keterangan: string|null}>
     */
    public function statusLama(PengajuanIzin $pengajuan): array
    {
        $hari = $this->hariTerisi($pengajuan);
        $lama = AbsensiMurid::query()->where('murid_id', $pengajuan->murid_id)
            ->whereBetween('tanggal', [$pengajuan->tanggal_mulai->toDateString(), $pengajuan->tanggal_selesai->toDateString()])
            ->get()->keyBy(fn (AbsensiMurid $a): string => $a->tanggal->toDateString());

        return array_map(fn (array $h): array => [
            'tanggal' => $h['tanggal'],
            'status' => $lama->get($h['tanggal']->toDateString())?->status->label(),
            'keterangan' => $lama->get($h['tanggal']->toDateString())?->keterangan,
        ], $hari);
    }

    /**
     * Menerima pengajuan dan mengisi absensinya.
     */
    public function terima(Akun $pemroses, PengajuanIzin $pengajuan): PengajuanIzin
    {
        return $this->proses($pemroses, $pengajuan, null);
    }

    /**
     * Menolak pengajuan dengan alasan.
     */
    public function tolak(Akun $pemroses, PengajuanIzin $pengajuan, string $alasan): PengajuanIzin
    {
        $alasan = trim($alasan);

        if ($alasan === '') {
            throw ValidationException::withMessages(['alasan' => 'Alasan penolakan wajib diisi.']);
        }

        if (mb_strlen($alasan) > 255) {
            throw ValidationException::withMessages(['alasan' => 'Alasan paling banyak 255 huruf.']);
        }

        return $this->proses($pemroses, $pengajuan, $alasan);
    }

    /**
     * Apakah akun boleh memproses pengajuan ini: pemegang izin semua kelas, atau wali kelas kelas pengajuan yang
     * penugasannya berlaku hari ini (guru pendamping tidak).
     */
    public static function boleh(Akun $akun, PengajuanIzin $pengajuan): bool
    {
        return match ($akun->lingkupIzin(Izin::AbsensiProsesIzinKelas)) {
            LingkupData::Semua => true,
            LingkupData::Kelas => Kelas::query()->diampuOleh($akun, hanyaWaliKelas: true)->whereKey($pengajuan->kelas_id)->exists(),
            default => false,
        };
    }

    /**
     * Pekerjaan bersama menerima dan menolak.
     */
    private function proses(Akun $pemroses, PengajuanIzin $pengajuan, ?string $alasanTolak): PengajuanIzin
    {
        if (! self::boleh($pemroses, $pengajuan)) {
            throw new AuthorizationException('Anda tidak berhak memproses pengajuan ini.');
        }

        return DB::transaction(function () use ($pemroses, $pengajuan, $alasanTolak): PengajuanIzin {
            $pengajuan = PengajuanIzin::query()->with(['murid', 'kelas.tahunAjaran'])->lockForUpdate()->findOrFail($pengajuan->id);

            if ($pengajuan->status !== StatusPengajuanIzin::Diajukan) {
                throw ValidationException::withMessages(['status' => "Pengajuan ini sudah {$pengajuan->status->label()} sehingga tidak dapat diproses lagi."]);
            }

            $rentang = KabariPengajuanIzin::rentang($pengajuan);

            if ($alasanTolak !== null) {
                $pengajuan->update(['status' => StatusPengajuanIzin::Ditolak, 'alasan_tolak' => $alasanTolak, 'diproses_oleh_id' => $pemroses->id, 'diproses_pada' => now()]);
                $this->catat->handle(AksiLog::PengajuanIzinTolak, "menolak pengajuan {$pengajuan->jenis->value} {$pengajuan->murid->nama_lengkap} {$rentang}", $pengajuan, nilaiBaru: ['alasan_tolak' => $alasanTolak], pelaku: $pemroses);
                $this->kabari->diproses($pengajuan);

                return $pengajuan;
            }

            if ($pengajuan->kelas->tahunAjaran->terkunci()) {
                throw ValidationException::withMessages(['status' => 'Tahun ajaran kelas ini sudah Selesai, jadi absensinya dikunci.']);
            }

            $diisi = 0;
            $ditimpa = [];

            foreach ($this->hariTerisi($pengajuan) as $h) {
                $catatan = AbsensiMurid::query()->where('murid_id', $pengajuan->murid_id)->whereDate('tanggal', $h['tanggal'])->lockForUpdate()->first();

                if ($catatan !== null && $catatan->status !== $pengajuan->jenis->statusAbsensi()) {
                    $ditimpa[$h['tanggal']->toDateString()] = $catatan->status->value;
                }

                AbsensiMurid::query()->updateOrCreate(
                    ['murid_id' => $pengajuan->murid_id, 'tanggal' => $h['tanggal']->toDateString()],
                    ['kelas_id' => $h['kelas_id'], 'status' => $pengajuan->jenis->statusAbsensi(), 'keterangan' => $pengajuan->keterangan, 'pengajuan_izin_id' => $pengajuan->id, 'diubah_oleh_id' => $pemroses->id],
                );
                $diisi++;
            }

            $pengajuan->update(['status' => StatusPengajuanIzin::Diterima, 'diproses_oleh_id' => $pemroses->id, 'diproses_pada' => now()]);
            $this->catat->handle(
                AksiLog::PengajuanIzinTerima,
                "menerima pengajuan {$pengajuan->jenis->value} {$pengajuan->murid->nama_lengkap} {$rentang}",
                $pengajuan,
                dataTambahan: ['hari_diisi' => $diisi, 'status_lama_ditimpa' => $ditimpa === [] ? null : $ditimpa],
                pelaku: $pemroses,
            );
            $this->kabari->diproses($pengajuan);

            return $pengajuan;
        });
    }

    /**
     * Mengisi lagi absensi dari pengajuan yang sudah Diterima pada tanggal yang baru menjadi hari efektif, misalnya
     * karena hari libur dihapus atau dipersingkat (absensi hari libur ikut terhapus saat libur dibuat). Hanya hari
     * dalam `$mulai` sampai `$selesai` yang belum punya catatan absensi, supaya isian guru tidak tertimpa. Tahun
     * ajaran yang sudah dikunci dilewati. Mengembalikan jumlah catatan yang diisi. Dipanggil di dalam transaksi pemanggil.
     */
    public function terapkanUlang(Carbon $mulai, Carbon $selesai): int
    {
        $diisi = 0;
        $pengajuan = PengajuanIzin::query()->with('kelas.tahunAjaran')
            ->where('status', StatusPengajuanIzin::Diterima)
            ->whereDate('tanggal_mulai', '<=', $selesai->toDateString())
            ->whereDate('tanggal_selesai', '>=', $mulai->toDateString())
            ->get();

        foreach ($pengajuan as $p) {
            if ($p->kelas->tahunAjaran->terkunci()) {
                continue;
            }

            foreach ($this->hariTerisi($p) as $h) {
                $tanggal = $h['tanggal']->toDateString();

                if ($tanggal < $mulai->toDateString() || $tanggal > $selesai->toDateString()) {
                    continue;
                }

                $baru = AbsensiMurid::query()->firstOrCreate(
                    ['murid_id' => $p->murid_id, 'tanggal' => $tanggal],
                    ['kelas_id' => $h['kelas_id'], 'status' => $p->jenis->statusAbsensi(), 'keterangan' => $p->keterangan, 'pengajuan_izin_id' => $p->id, 'diubah_oleh_id' => $p->diproses_oleh_id],
                );
                $diisi += $baru->wasRecentlyCreated ? 1 : 0;
            }
        }

        return $diisi;
    }

    /**
     * Hari efektif dalam rentang pengajuan (termasuk yang ke depan) beserta kelas murid pada hari itu. Hari tanpa
     * penempatan dilewati.
     *
     * @return list<array{tanggal: Carbon, kelas_id: int}>
     */
    private function hariTerisi(PengajuanIzin $pengajuan): array
    {
        $hari = $this->rekap->hariEfektif($pengajuan->tanggal_mulai, $pengajuan->tanggal_selesai, sampaiHariIni: false);

        if ($hari === []) {
            return [];
        }

        $penempatan = PenempatanKelas::query()->where('murid_id', $pengajuan->murid_id)
            ->bertumpuk($pengajuan->tanggal_mulai, $pengajuan->tanggal_selesai)->get();
        $hasil = [];

        foreach ($hari as $tanggal) {
            $p = $penempatan->first(fn (PenempatanKelas $p): bool => $p->tanggal_mulai->lte($tanggal) && ($p->tanggal_selesai === null || $p->tanggal_selesai->gte($tanggal)));

            if ($p !== null) {
                $hasil[] = ['tanggal' => $tanggal, 'kelas_id' => $p->kelas_id];
            }
        }

        return $hasil;
    }
}
