<?php

namespace App\Actions\Ppdb;

use App\Actions\Keuangan\KabariTagihanBaru;
use App\Actions\Sistem\CatatLog;
use App\Enums\Keuangan\KodeJenisTagihan;
use App\Enums\Keuangan\StatusTagihan;
use App\Enums\Sistem\AksiLog;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\Semester;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Keuangan\JenisTagihan;
use App\Models\Keuangan\Penagihan;
use App\Models\Keuangan\Tagihan;
use App\Models\Sistem\Akun;
use App\Support\Keuangan\HitungKeringanan;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * SPP susulan murid yang menjadi Aktif setelah tahun ajaran dimulai (alur 6 Pembuatan tagihan; spec 3.2 dan 4.5):
 * mulai bulan pertama semester saat ia menjadi Aktif sampai bulan ini, hanya bulan yang SPP-nya sudah dibuat untuk
 * murid lain (lewat penagihan SPP bulan itu). Bulan yang belum diproses dibuat SPP otomatis biasa. Bulan yang sudah
 * punya SPP, termasuk SPP Juli biaya penerimaan, dilewati. Keringanan SPP yang berlaku pada bulan itu ikut memotong
 * nominalnya (spec 11.14). Dipanggil di dalam transaksi pemanggil.
 */
class BuatSppSusulan
{
    public function __construct(private CatatLog $catat, private KabariTagihanBaru $kabari) {}

    /**
     * Membuat SPP susulan dan mengabari walinya. Mengembalikan tagihan yang dibuat.
     *
     * @return Collection<int, Tagihan>
     */
    public function handle(Murid $murid, TahunAjaran $tahun, CarbonInterface $tanggalAktif, ?Akun $pelaku, ?string $kodeKelompok = null): Collection
    {
        $jenis = JenisTagihan::query()->where('kode', KodeJenisTagihan::Spp)->firstOrFail();
        $bulanPenerimaan = CarbonImmutable::parse($tahun->tanggal_mulai)->startOfMonth();
        $punyaSppPenerimaan = Tagihan::query()
            ->where('murid_id', $murid->id)
            ->where('jenis_tagihan_id', $jenis->id)
            ->whereNotNull('pendaftaran_id')
            ->where('status', '<>', StatusTagihan::Dibatalkan)
            ->exists();
        $dibuat = collect();

        for ($bulan = self::awalSemester($tahun, $tanggalAktif); $bulan->lessThanOrEqualTo(CarbonImmutable::today()->startOfMonth()); $bulan = $bulan->addMonthNoOverflow()) {
            $akhir = $bulan->endOfMonth()->toDateString();
            $penagihan = Penagihan::query()->where('jenis_tagihan_id', $jenis->id)->whereDate('jatuh_tempo', $akhir)->first();
            $sudahAda = Tagihan::query()->where('murid_id', $murid->id)->where('jenis_tagihan_id', $jenis->id)->whereDate('bulan', $bulan->toDateString())->exists();

            if ($penagihan === null || $sudahAda || ($punyaSppPenerimaan && $bulan->equalTo($bulanPenerimaan))) {
                continue;
            }

            $dibuat->push(Tagihan::query()->create([
                'murid_id' => $murid->id,
                'jenis_tagihan_id' => $jenis->id,
                'penagihan_id' => $penagihan->id,
                'nama' => $penagihan->nama,
                'bulan' => $bulan->toDateString(),
                ...HitungKeringanan::kolomTagihan($penagihan->nominal, HitungKeringanan::sppBerlaku([$murid->id], $bulan)[$murid->id] ?? null),
                'jatuh_tempo' => $akhir,
                'dibuat_oleh_id' => $pelaku?->id,
            ])->setRelation('murid', $murid));
        }

        if ($dibuat->isNotEmpty()) {
            $this->catat->handle(
                AksiLog::TagihanSpp,
                "membuat SPP susulan {$dibuat->pluck('nama')->implode(', ')} untuk {$murid->nama_lengkap}",
                $murid,
                nilaiBaru: ['tagihan' => $dibuat->pluck('nominal', 'nama')->all()],
                pelaku: $pelaku,
                kodeKelompok: $kodeKelompok,
            );

            $this->kabari->handle($dibuat);
        }

        return $dibuat;
    }

    /**
     * Awal bulan pertama semester saat murid menjadi Aktif: semester yang sedang berjalan, atau semester berikutnya jika
     * tanggalnya di antara dua semester. Tanpa data semester, awal bulan tanggal mulai tahun ajaran.
     */
    public static function awalSemester(TahunAjaran $tahun, CarbonInterface $tanggal): CarbonImmutable
    {
        $semester = Semester::query()
            ->where('tahun_ajaran_id', $tahun->id)
            ->whereDate('tanggal_selesai', '>=', $tanggal->toDateString())
            ->orderBy('tanggal_mulai')
            ->first();

        return CarbonImmutable::parse($semester->tanggal_mulai ?? $tahun->tanggal_mulai)->startOfMonth();
    }
}
