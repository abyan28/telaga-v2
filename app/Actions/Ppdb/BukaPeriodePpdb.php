<?php

namespace App\Actions\Ppdb;

use App\Actions\Sistem\CatatLog;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Ppdb\StatusPeriodePpdb;
use App\Enums\Sistem\AksiLog;
use App\Models\Ppdb\PeriodePpdb;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Membuka periode PPDB dari Draf, atau membuka kembali periode yang Ditutup (alur 5, Periode PPDB; spec 4.1).
 * Hanya satu periode yang boleh Dibuka pada satu waktu.
 */
class BukaPeriodePpdb
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Mengubah status periode menjadi Dibuka dan mencatatnya di log.
     */
    public function handle(Akun $pelaku, PeriodePpdb $periode): PeriodePpdb
    {
        Gate::forUser($pelaku)->authorize('ppdb.periode');

        return DB::transaction(function () use ($pelaku, $periode) {
            // Semua baris periode dikunci, agar dua periode tidak terbuka bersamaan saat dua orang menekan Buka.
            $semua = PeriodePpdb::query()->with('tahunAjaran')->lockForUpdate()->get()->keyBy('id');
            $periode = $semua->get($periode->id) ?? throw ValidationException::withMessages(['periode' => 'Periode tidak ditemukan.']);
            $lama = $periode->status;

            if ($lama === StatusPeriodePpdb::Dibuka) {
                throw ValidationException::withMessages(['periode' => "Periode {$periode->nama()} sudah Dibuka."]);
            }

            $lain = $semua->first(fn (PeriodePpdb $p): bool => $p->id !== $periode->id && $p->status === StatusPeriodePpdb::Dibuka);

            if ($lain !== null) {
                throw ValidationException::withMessages(['periode' => "Periode {$lain->nama()} masih Dibuka. Tutup dulu periode itu."]);
            }

            if ($periode->tahunAjaran->status === StatusTahunAjaran::Selesai) {
                throw ValidationException::withMessages(['periode' => "Tahun ajaran {$periode->tahunAjaran->nama} sudah Selesai, jadi periodenya tidak dapat dibuka."]);
            }

            if ($periode->tanggal_tutup !== null && $periode->tanggal_tutup->lt(today())) {
                throw ValidationException::withMessages(['periode' => 'Tanggal tutup '.$periode->tanggal_tutup->format('d/m/Y').' sudah lewat. Ubah tanggal tutupnya dulu.']);
            }

            if (! $periode->dokumenWajib()->exists()) {
                throw ValidationException::withMessages(['periode' => 'Periode ini belum punya dokumen wajib.']);
            }

            $periode->update(['status' => StatusPeriodePpdb::Dibuka]);
            $kembali = $lama === StatusPeriodePpdb::Ditutup;

            $this->catat->handle(
                AksiLog::PpdbPeriodeBuka,
                ($kembali ? 'membuka kembali periode ' : 'membuka periode ').$periode->nama(),
                $periode,
                nilaiLama: ['status' => $lama->value],
                nilaiBaru: ['status' => StatusPeriodePpdb::Dibuka->value],
                pelaku: $pelaku,
            );

            return $periode;
        });
    }
}
