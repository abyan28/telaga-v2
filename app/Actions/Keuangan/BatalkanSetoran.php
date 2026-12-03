<?php

namespace App\Actions\Keuangan;

use App\Actions\Sistem\CatatLog;
use App\Enums\Keuangan\StatusSetoran;
use App\Enums\Sistem\AksiLog;
use App\Models\Keuangan\MutasiTabungan;
use App\Models\Keuangan\SetoranTabungan;
use App\Models\Keuangan\TransaksiKas;
use App\Models\Sistem\Akun;
use App\Support\Keuangan\BukuKas;
use App\Support\Keuangan\BukuTabungan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Membatalkan setoran tabungan (alur 7, Koreksi). Setoran Dicatat cukup berstatus Dibatalkan. Setoran Diposting
 * mendapat baris pembalik di kedua buku besar, dan ditolak jika saldo salah satu anak akan kurang dari 0.
 */
class BatalkanSetoran
{
    public function __construct(private CatatLog $catat, private BukuTabungan $tabungan, private BukuKas $kas) {}

    /**
     * Membatalkan setoran dengan alasan.
     */
    public function handle(Akun $pelaku, SetoranTabungan $setoran, ?string $alasan): SetoranTabungan
    {
        Gate::forUser($pelaku)->authorize('batalkan', $setoran);

        $isian = Validator::make(['alasan' => $alasan], [
            'alasan' => ['required', 'string', 'max:255'],
        ], ['alasan.required' => 'Alasan pembatalan wajib diisi.'], ['alasan' => 'Alasan'])->validate();
        $alasan = trim((string) $isian['alasan']);

        return DB::transaction(function () use ($pelaku, $setoran, $alasan) {
            $statusAwal = $setoran->status;
            $setoran = SetoranTabungan::query()->with(['rincian', 'kelas'])->lockForUpdate()->findOrFail($setoran->id);

            if ($setoran->status !== $statusAwal || $setoran->status === StatusSetoran::Dibatalkan) {
                throw ValidationException::withMessages(['alasan' => "Setoran ini sudah {$setoran->status->label()}. Muat ulang halaman."]);
            }

            if ($setoran->status === StatusSetoran::Diposting) {
                $mutasi = MutasiTabungan::query()
                    ->whereIn('setoran_tabungan_rincian_id', $setoran->rincian->modelKeys())
                    ->whereNull('membatalkan_id')
                    ->whereDoesntHave('pembalik')
                    ->orderBy('id')
                    ->get();

                foreach ($mutasi as $satu) {
                    $this->tabungan->batalkan($satu, $alasan, $pelaku);
                }

                $baris = TransaksiKas::query()->where('setoran_tabungan_id', $setoran->id)->whereNull('membatalkan_id')->whereDoesntHave('pembalik')->get();

                foreach ($baris as $satu) {
                    $this->kas->batalkan($satu, $alasan, $pelaku);
                }
            }

            $setoran->update([
                'status' => StatusSetoran::Dibatalkan,
                'alasan_batal' => $alasan,
                'dibatalkan_oleh_id' => $pelaku->id,
                'dibatalkan_pada' => now(),
            ]);

            $this->catat->handle(
                AksiLog::TabunganBatal,
                "membatalkan {$setoran->label()}",
                $setoran,
                nilaiLama: ['status' => $statusAwal->value],
                nilaiBaru: ['status' => StatusSetoran::Dibatalkan->value, 'alasan_batal' => $alasan],
                pelaku: $pelaku,
            );

            return $setoran;
        });
    }
}
