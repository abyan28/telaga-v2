<?php

namespace App\Actions\Keuangan;

use App\Actions\Sistem\CatatLog;
use App\Enums\Keuangan\StatusPembayaran;
use App\Enums\Sistem\AksiLog;
use App\Models\Keuangan\Pembayaran;
use App\Models\Keuangan\Tagihan;
use App\Models\Sistem\Akun;
use App\Support\Rupiah;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Membatalkan pembayaran Sah yang ternyata salah catat (alur 6, Koreksi dan pengembalian). Pembayaran tidak diubah atau
 * dihapus, hanya berstatus Dibatalkan beserta alasannya, lalu status tagihan dihitung ulang. Nomor kuitansi tetap
 * tersimpan agar urutannya tidak berlubang. Pembayaran dari tabungan mengembalikan nominalnya ke saldo tabungan.
 */
class BatalkanPembayaran
{
    public function __construct(
        private CatatLog $catat,
        private HitungUlangTagihan $hitungUlang,
        private CatatKasPembayaran $kas,
        private BayarDariTabungan $tabungan,
    ) {}

    /**
     * Membatalkan pembayaran Sah. Ditolak jika tagihannya sudah punya pengembalian yang membuat `terbayar` kurang dari 0.
     */
    public function handle(Akun $pelaku, Pembayaran $pembayaran, ?string $alasan): Pembayaran
    {
        Gate::forUser($pelaku)->authorize('pembayaran.batal');

        $isian = Validator::make(['alasan' => $alasan], [
            'alasan' => ['required', 'string', 'max:255'],
        ], ['alasan.required' => 'Alasan pembatalan wajib diisi.'], ['alasan' => 'Alasan'])->validate();

        return DB::transaction(function () use ($pelaku, $pembayaran, $isian) {
            $pembayaran = Pembayaran::query()->with('pembagian')->lockForUpdate()->findOrFail($pembayaran->id);

            if ($pembayaran->status !== StatusPembayaran::Sah) {
                throw ValidationException::withMessages(['alasan' => "Hanya pembayaran Sah yang dapat dibatalkan. Pembayaran ini {$pembayaran->status->label()}."]);
            }

            $bagian = $pembayaran->pembagian->mapWithKeys(fn ($b): array => [$b->tagihan_id => $b->jumlah])->all();
            $tagihan = Tagihan::query()->with(['murid', 'pendaftaran'])->whereKey(array_keys($bagian))->lockForUpdate()->get();

            foreach ($tagihan as $satu) {
                if ($satu->terbayar - $bagian[$satu->id] < 0) {
                    throw ValidationException::withMessages(['alasan' => "Tagihan {$satu->label()} sudah punya pengembalian uang. Batalkan pengembaliannya lebih dulu."]);
                }
            }

            $pembayaran->update([
                'status' => StatusPembayaran::Dibatalkan,
                'alasan_batal' => trim((string) $isian['alasan']),
                'dibatalkan_oleh_id' => $pelaku->id,
                'dibatalkan_pada' => now(),
            ]);

            $this->hitungUlang->handle(array_keys($bagian));
            // Pembayaran dari tabungan: titipan keluar dan mutasi dibalik lebih dulu, agar saldo tabungan kembali dan saldo
            // akun kas tidak sempat kurang dari nol saat uang masuknya dibalik.
            $this->tabungan->balikPembayaran($pembayaran, (string) $pembayaran->alasan_batal, $pelaku);
            $this->kas->balikPembayaran($pembayaran, (string) $pembayaran->alasan_batal, $pelaku);

            $this->catat->handle(
                AksiLog::PembayaranBatal,
                'membatalkan pembayaran '.trim(($pembayaran->nomor_kuitansi ?? '').' '.Rupiah::format($pembayaran->jumlah)).' untuk '.$pembayaran->namaMurid(),
                $pembayaran,
                nilaiLama: ['status' => StatusPembayaran::Sah->value],
                nilaiBaru: ['status' => StatusPembayaran::Dibatalkan->value, 'alasan_batal' => $pembayaran->alasan_batal],
                pelaku: $pelaku,
            );

            return $pembayaran;
        });
    }
}
