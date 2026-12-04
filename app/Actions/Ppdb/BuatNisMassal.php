<?php

namespace App\Actions\Ppdb;

use App\Actions\Sistem\CatatLog;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Ppdb\StatusPendaftaran;
use App\Enums\Ppdb\StatusPeriodePpdb;
use App\Enums\Sistem\AksiLog;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Ppdb\PeriodePpdb;
use App\Models\Sistem\Akun;
use App\Support\Ppdb\BiayaPenerimaan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * NIS massal satu periode (alur 5 NIS dan menjadi murid aktif; spec 4.5): setelah periode Ditutup dan NSM diisi,
 * untuk anak yang diterima dan belum punya NIS, yaitu Calon yang memenuhi syarat atau dikecualikan, serta murid yang
 * sudah Aktif. Urut abjad nama. Dapat dijalankan ulang: yang memenuhi syarat belakangan mendapat nomor lanjutan.
 */
class BuatNisMassal
{
    public function __construct(private CatatLog $catat, private BeriNis $nis) {}

    /**
     * Membuat NIS dan mengembalikan jumlah anak yang mendapatkannya.
     *
     * @throws ValidationException
     */
    public function handle(Akun $pelaku, PeriodePpdb $periode): int
    {
        Gate::forUser($pelaku)->authorize('ppdb.nis');

        return DB::transaction(function () use ($pelaku, $periode): int {
            $periode = PeriodePpdb::query()->with('tahunAjaran')->lockForUpdate()->findOrFail($periode->id);
            $this->periksa($periode);

            $kode = (string) Str::uuid();
            $daftar = $this->penerima($periode, kunci: true);

            foreach ($daftar as $pendaftaran) {
                $nis = $this->nis->beri($pendaftaran->murid, $periode->tahunAjaran);

                $this->catat->handle(
                    AksiLog::PpdbNis,
                    "membuat NIS {$nis} untuk {$pendaftaran->murid->nama_lengkap}",
                    $pendaftaran->murid,
                    nilaiBaru: ['nis' => $nis],
                    dataTambahan: ['periode' => $periode->nama()],
                    pelaku: $pelaku,
                    kodeKelompok: $kode,
                );
            }

            return $daftar->count();
        });
    }

    /**
     * Ringkasan untuk jendela konfirmasi: jumlah anak dan contoh NIS pertama.
     *
     * @return array{jumlah: int, contoh: string|null}
     */
    public function pratinjau(PeriodePpdb $periode): array
    {
        $periode->loadMissing('tahunAjaran');

        return ['jumlah' => $this->penerima($periode)->count(), 'contoh' => $this->nis->contohBerikutnya($periode->tahunAjaran)];
    }

    /**
     * Menolak jika periode belum Ditutup atau NSM belum diisi.
     *
     * @throws ValidationException
     */
    public function periksa(PeriodePpdb $periode): void
    {
        if ($periode->status !== StatusPeriodePpdb::Ditutup) {
            throw ValidationException::withMessages(['periode' => "NIS dibuat setelah periode {$periode->nama()} Ditutup."]);
        }

        if ($this->nis->nsm() === null) {
            throw ValidationException::withMessages(['periode' => 'NSM sekolah belum diisi. Isi dulu di Pengaturan.']);
        }
    }

    /**
     * Pendaftaran yang muridnya akan mendapat NIS, urut abjad nama murid.
     *
     * @return Collection<int, Pendaftaran>
     */
    private function penerima(PeriodePpdb $periode, bool $kunci = false): Collection
    {
        $calon = BiayaPenerimaan::saring(BeriPengecualian::kueriCalon(), BiayaPenerimaan::MEMENUHI, denganDikecualikan: true)->select('pendaftaran.id');

        return Pendaftaran::query()
            ->with('murid')
            ->where('periode_ppdb_id', $periode->id)
            ->where('status', StatusPendaftaran::Diterima)
            ->whereHas('murid', fn (Builder $murid) => $murid->whereNull('nis')->whereIn('status', [StatusMurid::Calon, StatusMurid::Aktif]))
            ->where(fn (Builder $q) => $q
                ->whereIn('id', $calon)
                ->orWhereHas('murid', fn (Builder $murid) => $murid->where('status', StatusMurid::Aktif)))
            ->when($kunci, fn (Builder $q) => $q->lockForUpdate())
            ->get()
            ->sortBy(fn (Pendaftaran $p): string => mb_strtolower($p->murid->nama_lengkap).'#'.$p->id)
            ->values();
    }
}
