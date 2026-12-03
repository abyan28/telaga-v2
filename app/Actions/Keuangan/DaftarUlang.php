<?php

namespace App\Actions\Keuangan;

use App\Enums\Kesiswaan\HasilKenaikan;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Keuangan\KodeJenisTagihan;
use App\Enums\Keuangan\StatusTagihan;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Kesiswaan\Tingkat;
use App\Models\Keuangan\JenisTagihan;
use App\Models\Keuangan\Tagihan;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Aturan tagihan Daftar ulang (alur 6, Pembuatan tagihan): ditagih menjelang tahun ajaran baru kepada murid Aktif
 * yang akan berada di Kelompok B tahun berikutnya, yaitu murid Kelompok A tahun Aktif dan murid Kelompok B yang
 * direncanakan tinggal kelas. Jatuh tempo harus sebelum tahun berikutnya dimulai. Satu murid satu Daftar ulang
 * per pergantian tahun.
 */
class DaftarUlang
{
    /**
     * Tahun Aktif dan tahun berikutnya. Ditolak jika salah satunya belum ada.
     *
     * @return array{0: TahunAjaran, 1: TahunAjaran}
     */
    public static function periode(): array
    {
        $aktif = TahunAjaran::aktif();
        $berikutnya = TahunAjaran::tujuanKenaikan();

        if ($aktif === null || $berikutnya === null) {
            throw ValidationException::withMessages(['jenis_tagihan_id' => 'Daftar ulang butuh tahun ajaran Aktif dan tahun ajaran berikutnya. Buat tahun ajaran berikutnya lebih dulu di halaman Tahun Ajaran.']);
        }

        return [$aktif, $berikutnya];
    }

    /**
     * Murid Aktif yang ditagih Daftar ulang: hari ini di kelas Kelompok A tahun Aktif, atau punya rencana
     * tinggal kelas ke tahun berikutnya. Murid yang sudah punya Daftar ulang di periode ini tidak ikut.
     *
     * @return Collection<int, Murid>
     */
    public static function muridSasaran(TahunAjaran $aktif, TahunAjaran $berikutnya): Collection
    {
        $jenis = JenisTagihan::berkode(KodeJenisTagihan::DaftarUlang);
        $urutanAkhir = (int) Tingkat::query()->max('urutan');

        return Murid::query()
            ->where('status', StatusMurid::Aktif)
            ->where(function (Builder $q) use ($aktif, $berikutnya, $urutanAkhir): void {
                // Kelompok A: tingkat yang bukan tingkat akhir, karena muridnya selalu naik ke Kelompok B (alur 4).
                $q->whereHas('penempatanHariIni.kelas', fn (Builder $kelas) => $kelas
                    ->where('tahun_ajaran_id', $aktif->id)
                    ->whereHas('tingkat', fn (Builder $tingkat) => $tingkat->where('urutan', '<', $urutanAkhir)))
                    ->orWhereHas('rencanaKenaikan', fn (Builder $rencana) => $rencana
                        ->where('tahun_ajaran_id', $berikutnya->id)
                        ->where('hasil', HasilKenaikan::TinggalKelas)
                        ->whereNull('diterapkan_pada'));
            })
            ->whereDoesntHave('tagihan', fn (Builder $tagihan) => self::diPeriode($tagihan, $jenis, $aktif, $berikutnya))
            ->orderBy('nama_lengkap')
            ->get();
    }

    /**
     * Memeriksa Daftar ulang satuan untuk satu murid: periode ada, jatuh tempo sebelum tahun berikutnya mulai,
     * dan murid belum punya Daftar ulang di periode ini. Jenis lain tidak diperiksa.
     */
    public static function periksaSatuan(JenisTagihan $jenis, Murid $murid, CarbonInterface $jatuhTempo): void
    {
        if ($jenis->kode !== KodeJenisTagihan::DaftarUlang) {
            return;
        }

        [$aktif, $berikutnya] = self::periode();
        self::periksaJatuhTempo($jatuhTempo, $berikutnya);

        if ($murid->tagihan()->where(fn (Builder $q) => self::diPeriode($q, $jenis, $aktif, $berikutnya))->exists()) {
            throw ValidationException::withMessages(['murid_id' => "Murid {$murid->nama_lengkap} sudah punya tagihan Daftar ulang untuk tahun ajaran {$berikutnya->nama}."]);
        }
    }

    /**
     * Jatuh tempo Daftar ulang harus sebelum tanggal mulai tahun berikutnya.
     */
    public static function periksaJatuhTempo(CarbonInterface $jatuhTempo, TahunAjaran $berikutnya): void
    {
        if ($jatuhTempo->toDateString() >= $berikutnya->tanggal_mulai->toDateString()) {
            throw ValidationException::withMessages(['jatuh_tempo' => "Jatuh tempo Daftar ulang harus sebelum tahun ajaran {$berikutnya->nama} dimulai ({$berikutnya->tanggal_mulai->format('d/m/Y')})."]);
        }
    }

    /**
     * Tagihan Daftar ulang yang tidak dibatalkan dengan jatuh tempo di antara mulai tahun Aktif dan mulai tahun berikutnya.
     *
     * @param  Builder<Tagihan>  $tagihan
     * @return Builder<Tagihan>
     */
    private static function diPeriode(Builder $tagihan, JenisTagihan $jenis, TahunAjaran $aktif, TahunAjaran $berikutnya): Builder
    {
        return $tagihan
            ->where('jenis_tagihan_id', $jenis->id)
            ->where('status', '!=', StatusTagihan::Dibatalkan)
            ->where('jatuh_tempo', '>=', $aktif->tanggal_mulai->toDateString())
            ->where('jatuh_tempo', '<', $berikutnya->tanggal_mulai->toDateString());
    }
}
