<?php

namespace App\Actions\Keuangan;

use App\Actions\Sistem\CatatLog;
use App\Enums\Keuangan\StatusPembayaran;
use App\Enums\Sistem\AksiLog;
use App\Models\Keuangan\Pembayaran;
use App\Models\Sistem\Akun;
use App\Support\Rupiah;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Bendahara menolak bukti transfer yang tidak cocok dengan mutasi rekening (alur 6, Status pembayaran). Alasan wajib dan
 * dikirim ke wali. Tagihan tidak berubah, sehingga wali dapat mengunggah bukti lagi.
 */
class TolakPembayaran
{
    public function __construct(private CatatLog $catat, private KabariPembayaran $kabari) {}

    /**
     * Menandai pembayaran yang Menunggu verifikasi sebagai Ditolak.
     */
    public function handle(Akun $pelaku, Pembayaran $pembayaran, ?string $alasan): Pembayaran
    {
        Gate::forUser($pelaku)->authorize('pembayaran.verifikasi');

        $isian = Validator::make(['alasan' => $alasan], [
            'alasan' => ['required', 'string', 'max:255'],
        ], ['alasan.required' => 'Alasan penolakan wajib diisi.'], ['alasan' => 'Alasan'])->validate();

        return DB::transaction(function () use ($pelaku, $pembayaran, $isian) {
            $pembayaran = Pembayaran::query()->lockForUpdate()->findOrFail($pembayaran->id);

            if ($pembayaran->status !== StatusPembayaran::MenungguVerifikasi) {
                throw ValidationException::withMessages(['alasan' => "Pembayaran ini sudah berstatus {$pembayaran->status->label()}."]);
            }

            $pembayaran->update([
                'status' => StatusPembayaran::Ditolak,
                'diverifikasi_oleh_id' => $pelaku->id,
                'alasan_tolak' => trim((string) $isian['alasan']),
                'ditolak_pada' => now(),
            ]);

            $this->catat->handle(
                AksiLog::PembayaranTolak,
                'menolak bukti transfer '.Rupiah::format($pembayaran->jumlah).' untuk '.$pembayaran->namaMurid(),
                $pembayaran,
                nilaiLama: ['status' => StatusPembayaran::MenungguVerifikasi->value],
                nilaiBaru: ['status' => StatusPembayaran::Ditolak->value, 'alasan_tolak' => $pembayaran->alasan_tolak],
                pelaku: $pelaku,
            );

            $this->kabari->ditolak($pembayaran);

            return $pembayaran;
        });
    }
}
